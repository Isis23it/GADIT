<?php

namespace App\Console\Commands;

use App\Actions\Importacion\ImportarConcentrado;
use App\Actions\Importacion\ImportarGastos;
use App\Actions\Importacion\LeerHojasExcel;
use App\Actions\Importacion\VerificarPrecondiciones;
use App\Enums\AccionBitacora;
use App\Models\Bitacora;
use Brick\Math\BigDecimal;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ImportarExcel extends Command
{
    protected $signature = 'gadit:importar-excel
                            {archivo : Ruta al archivo .xlsx}
                            {--simular : Lee y valida sin persistir cambios}
                            {--solo= : Procesa solo una sección: gadit|gadit2|concentrado}';

    protected $description = 'Importa un Excel de gastos a la base de datos (RF-72)';

    public function handle(LeerHojasExcel $lector): int
    {
        $ruta = (string) $this->argument('archivo');
        $simular = (bool) $this->option('simular');

        if (! file_exists($ruta)) {
            $this->error("Archivo no encontrado: {$ruta}");

            return self::FAILURE;
        }

        // IMP-01: precondiciones
        $faltantes = (new VerificarPrecondiciones)->handle();

        if ($faltantes) {
            $this->error('Precondiciones incumplidas:');
            foreach ($faltantes as $f) {
                $this->line("  • {$f}");
            }

            return 2;
        }

        // IMP-02: verificar hojas y SHA-256
        $sha256 = (string) hash_file('sha256', $ruta);

        try {
            $hojas = $lector->leer($ruta);
        } catch (\RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        // IMP-03: todo o nada
        $resultados = [];
        $errores = [];
        $nombre = basename($ruta);

        DB::beginTransaction();
        try {
            $resultados['gadit'] = $this->procesarGadit($hojas['gadit']);
            $resultados['gadit2'] = $this->procesarGadit2($hojas['gadit2']);
            $resultados['concentrado'] = $this->procesarConcentrado($hojas['concentrado']);

            $errores = array_merge(
                $resultados['gadit']['errores'],
                $resultados['gadit2']['errores'],
                $resultados['concentrado']['errores'],
            );

            if ($errores || $simular) {
                // IMP-20: en simulacro o con errores nunca se persiste
                DB::rollBack();
            } else {
                // IMP-20/RN-21: bitácora en la misma transacción que los datos
                $this->guardarBitacora($nombre, $sha256, $resultados);
                DB::commit();
            }
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        $this->emitirReporte($nombre, $sha256, $simular, $resultados);
        $this->guardarJson($nombre, $sha256, $simular, $resultados);

        return $errores ? self::FAILURE : self::SUCCESS;
    }

    // ── procesadores ─────────────────────────────────────────────────────────

    /**
     * @param  list<list<mixed>>  $filas
     * @return array<string, mixed>
     */
    private function procesarGadit(array $filas): array
    {
        return (new ImportarGastos)->handle('GADIT', $filas);
    }

    /**
     * @param  list<list<mixed>>  $filas
     * @return array<string, mixed>
     */
    private function procesarGadit2(array $filas): array
    {
        return (new ImportarGastos)->handle('GADIT 2', $filas);
    }

    /**
     * @param  list<list<mixed>>  $filas
     * @return array<string, mixed>
     */
    private function procesarConcentrado(array $filas): array
    {
        $resultado = (new ImportarConcentrado)->handle($filas);

        foreach ($resultado['advertencias'] as $adv) {
            $this->warn($adv);
        }

        return $resultado;
    }

    // ── salida ────────────────────────────────────────────────────────────────

    /** @param array<string, mixed> $resultados */
    private function emitirReporte(string $nombre, string $sha256, bool $simular, array $resultados): void
    {
        $modo = $simular ? 'simulacro' : 'real';

        // 1. Encabezado
        $this->line('');
        $this->info("Archivo : {$nombre}");
        $this->info("SHA-256 : {$sha256}");
        $this->info("Modo    : {$modo}");
        $this->info('Fecha   : '.now()->format('d/m/Y H:i:s'));

        // 2. Por hoja de gastos
        foreach (['gadit' => 'GADIT', 'gadit2' => 'GADIT 2'] as $clave => $etiqueta) {
            $r = $resultados[$clave] ?? [];
            $this->line('');
            $this->line("── {$etiqueta} ──────────────────────────────────────────────");
            $this->line(sprintf('  Importadas      : %d', (int) ($r['importados'] ?? 0)));
            $this->line(sprintf('  Ya existentes   : %d', (int) ($r['ya_existentes'] ?? 0)));
            $this->line(sprintf('  Sin importe     : %d', count($r['sin_importe'] ?? [])));
            $this->line(sprintf('  Con error       : %d', count($r['errores'] ?? [])));
            $this->line(sprintf('  Suma leída      : $%s', $r['suma_leida'] ?? '0.00'));
            $this->line(sprintf('  TOTAL Excel     : %s', $r['total_excel'] !== null ? '$'.$r['total_excel'] : '(no presente)'));
            if (($r['fecha_min'] ?? null) !== null) {
                $this->line(sprintf('  Rango fechas    : %s — %s', $r['fecha_min'], $r['fecha_max'] ?? ''));
            }
            if (! empty($r['sin_importe'])) {
                $this->line('  Sin importe (omitidas):');
                foreach ($r['sin_importe'] as $s) {
                    $this->line("    · {$s}");
                }
            }
        }

        // 3. Por cuenta y por grupo (gastos GADIT + GADIT 2 combinados)
        $porCuenta = $this->combinarMapa($resultados, 'por_cuenta');
        $porGrupo = $this->combinarMapa($resultados, 'por_grupo');

        if ($porCuenta) {
            $this->line('');
            $this->line('── Por cuenta ───────────────────────────────────────────────');
            foreach ($porCuenta as $cuenta => $stats) {
                $this->line(sprintf('  %-30s %4d partidas  $%s', $cuenta, $stats['partidas'], $stats['importe']));
            }
        }

        if ($porGrupo) {
            $this->line('');
            $this->line('── Por grupo ────────────────────────────────────────────────');
            foreach ($porGrupo as $grupo => $stats) {
                $this->line(sprintf('  %-24s %4d partidas  $%s', $grupo, $stats['partidas'], $stats['importe']));
            }
        }

        // 4. Observaciones de gastos
        $etiquetasSinMapear = $this->combinarConteos($resultados, 'sin_mapear');
        $sinNumero = array_merge($resultados['gadit']['sin_numero'] ?? [], $resultados['gadit2']['sin_numero'] ?? []);
        $gruposIdenticos = array_merge($resultados['gadit']['grupos_identicos'] ?? [], $resultados['gadit2']['grupos_identicos'] ?? []);
        $conNotaResp = (int) ($resultados['gadit']['con_nota_resp'] ?? 0) + (int) ($resultados['gadit2']['con_nota_resp'] ?? 0);
        $beneficiarios = $this->combinarMapa($resultados, 'beneficiarios');
        $csbG = $resultados['gadit']['comisiones_sin_beneficiario'] ?? ['partidas' => 0, 'importe' => '0.00'];
        $csbG2 = $resultados['gadit2']['comisiones_sin_beneficiario'] ?? ['partidas' => 0, 'importe' => '0.00'];
        $csbPartidas = (int) $csbG['partidas'] + (int) $csbG2['partidas'];
        $csbImporte = (string) BigDecimal::of((string) $csbG['importe'])->plus((string) $csbG2['importe'])->toScale(2);

        if ($etiquetasSinMapear) {
            $this->line('');
            $this->warn('Etiquetas de categoría sin mapear (IMP-09):');
            foreach ($etiquetasSinMapear as $etiq => $cnt) {
                $this->line("  {$etiq}: {$cnt} ".($cnt === 1 ? 'partida' : 'partidas'));
            }
        }

        if ($sinNumero) {
            $this->line('');
            $this->line('Partidas sin número: '.count($sinNumero).' (filas '.implode(', ', $sinNumero).')');
        }

        if ($gruposIdenticos) {
            $this->line('');
            $this->warn('Grupos de partidas idénticas ('.count($gruposIdenticos).' grupos):');
            foreach ($gruposIdenticos as $g) {
                $nos = array_map(fn ($e) => $e['no'] !== null ? (string) $e['no'] : "fila {$e['fila']}", $g['entradas']);
                $this->line("  {$g['fecha']} \${$g['importe']} {$g['concepto']} [{$g['responsable']}] → Nos ".implode(', ', $nos));
            }
        }

        if ($conNotaResp > 0) {
            $this->line('');
            $this->line("Partidas con nota de responsable original: {$conNotaResp}");
        }

        if ($beneficiarios) {
            $this->line('');
            $this->line('Beneficiarios asignados:');
            foreach ($beneficiarios as $beneficiario => $stats) {
                $this->line("  {$beneficiario}: {$stats['partidas']} partidas, \${$stats['importe']}");
            }
        }

        if ($csbPartidas > 0) {
            $this->line("Comisiones sin beneficiario: {$csbPartidas} partidas, \${$csbImporte}");
        }

        // 5. CONCENTRADO
        $rc = $resultados['concentrado'] ?? [];
        $this->line('');
        $this->line('── CONCENTRADO ──────────────────────────────────────────────');
        $this->line(sprintf('  Clientes creados    : %d', (int) ($rc['clientes_creados'] ?? 0)));
        $this->line(sprintf('  Proyectos creados   : %d', (int) ($rc['proyectos_creados'] ?? 0)));
        $this->line(sprintf('  Contratos           : %d  $%s', (int) ($rc['importados_contratos'] ?? 0), $rc['suma_contratos'] ?? '0.00'));
        $this->line(sprintf('  Facturas            : %d  $%s subtotal', (int) ($rc['importados_facturas'] ?? 0), $rc['suma_subtotales'] ?? '0.00'));
        $this->line(sprintf('  Cobros              : %d  $%s  IVA $%s', (int) ($rc['importados_cobros'] ?? 0), $rc['suma_cobros'] ?? '0.00', $rc['iva_cobrado'] ?? '0.00'));

        // 6. Autocomprobaciones (IMP-19)
        $autocomp = array_merge(
            $resultados['gadit']['autocomprobaciones'] ?? [],
            $resultados['gadit2']['autocomprobaciones'] ?? [],
            $resultados['concentrado']['autocomprobaciones'] ?? [],
        );

        if ($autocomp) {
            $this->line('');
            $this->line('── Autocomprobaciones (IMP-19) ──────────────────────────────');
            foreach ($autocomp as $a) {
                $icono = $a['ok'] ? '✓' : '✗';
                $this->line(sprintf('  %s %-46s esperado $%s, obtenido $%s', $icono, $a['nombre'], $a['esperado'], $a['obtenido']));
            }
        }

        // 7. Errores
        $erroresTodos = array_merge(
            $resultados['gadit']['errores'] ?? [],
            $resultados['gadit2']['errores'] ?? [],
            $resultados['concentrado']['errores'] ?? [],
        );

        $this->line('');
        if ($erroresTodos) {
            $this->error(sprintf('Errores encontrados (%d):', count($erroresTodos)));
            foreach ($erroresTodos as $e) {
                $this->line("  • {$e}");
            }
        } else {
            $this->info($simular ? 'Sin errores (no se guardaron cambios).' : 'Importación completada.');
        }
    }

    /** @param array<string, mixed> $resultados */
    private function guardarJson(string $nombre, string $sha256, bool $simular, array $resultados): void
    {
        $ts = now()->format('Ymd-His');
        $sufijo = $simular ? '-simulacro' : '';
        $archivo = "importaciones/{$ts}{$sufijo}.json";

        Storage::put($archivo, (string) json_encode(
            $this->buildResumen($nombre, $sha256, $simular, $resultados),
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
        ));
    }

    /** @param array<string, mixed> $resultados */
    private function guardarBitacora(string $nombre, string $sha256, array $resultados): void
    {
        Bitacora::create([
            'usuario_id' => null,
            'tabla' => 'importacion',
            'registro_id' => 0,
            'accion' => AccionBitacora::Crear,
            'antes' => null,
            'despues' => $this->buildResumen($nombre, $sha256, false, $resultados),
        ]);
    }

    // ── helpers ───────────────────────────────────────────────────────────────

    /**
     * Construye el resumen estructurado para JSON y bitácora.
     *
     * @param  array<string, mixed>  $resultados
     * @return array<string, mixed>
     */
    private function buildResumen(string $nombre, string $sha256, bool $simular, array $resultados): array
    {
        $autocomp = array_merge(
            $resultados['gadit']['autocomprobaciones'] ?? [],
            $resultados['gadit2']['autocomprobaciones'] ?? [],
            $resultados['concentrado']['autocomprobaciones'] ?? [],
        );

        $erroresTodos = array_merge(
            $resultados['gadit']['errores'] ?? [],
            $resultados['gadit2']['errores'] ?? [],
            $resultados['concentrado']['errores'] ?? [],
        );

        return [
            'archivo' => $nombre,
            'sha256' => $sha256,
            'modo' => $simular ? 'simulacro' : 'real',
            'fecha' => now()->toIso8601String(),
            'gadit' => $this->resumenHoja($resultados['gadit'] ?? []),
            'gadit2' => $this->resumenHoja($resultados['gadit2'] ?? []),
            'concentrado' => [
                'clientes_creados' => $resultados['concentrado']['clientes_creados'] ?? 0,
                'proyectos_creados' => $resultados['concentrado']['proyectos_creados'] ?? 0,
                'contratos' => $resultados['concentrado']['importados_contratos'] ?? 0,
                'facturas' => $resultados['concentrado']['importados_facturas'] ?? 0,
                'cobros' => $resultados['concentrado']['importados_cobros'] ?? 0,
                'suma_contratos' => $resultados['concentrado']['suma_contratos'] ?? '0.00',
                'suma_subtotales' => $resultados['concentrado']['suma_subtotales'] ?? '0.00',
                'suma_cobros' => $resultados['concentrado']['suma_cobros'] ?? '0.00',
                'iva_cobrado' => $resultados['concentrado']['iva_cobrado'] ?? '0.00',
            ],
            'autocomprobaciones' => $autocomp,
            'errores' => $erroresTodos,
        ];
    }

    /**
     * @param  array<string, mixed>  $r
     * @return array<string, mixed>
     */
    private function resumenHoja(array $r): array
    {
        return [
            'importados' => $r['importados'] ?? 0,
            'ya_existentes' => $r['ya_existentes'] ?? 0,
            'suma_leida' => $r['suma_leida'] ?? '0.00',
            'total_excel' => $r['total_excel'] ?? null,
            'fecha_min' => $r['fecha_min'] ?? null,
            'fecha_max' => $r['fecha_max'] ?? null,
            'sin_importe' => $r['sin_importe'] ?? [],
            'sin_numero' => $r['sin_numero'] ?? [],
            'sin_mapear' => $r['sin_mapear'] ?? [],
            'grupos_identicos' => $r['grupos_identicos'] ?? [],
            'con_nota_resp' => $r['con_nota_resp'] ?? 0,
            'beneficiarios' => $r['beneficiarios'] ?? [],
            'comisiones_sin_beneficiario' => $r['comisiones_sin_beneficiario'] ?? ['partidas' => 0, 'importe' => '0.00'],
            'por_cuenta' => $r['por_cuenta'] ?? [],
            'por_grupo' => $r['por_grupo'] ?? [],
            'autocomprobaciones' => $r['autocomprobaciones'] ?? [],
        ];
    }

    /**
     * Combina mapas [nombre => {partidas, importe}] de GADIT y GADIT 2.
     *
     * @param  array<string, mixed>  $resultados
     * @return array<string, array{partidas: int, importe: string}>
     */
    private function combinarMapa(array $resultados, string $clave): array
    {
        $total = [];
        foreach (['gadit', 'gadit2'] as $hoja) {
            foreach ($resultados[$hoja][$clave] ?? [] as $nombre => $stats) {
                $total[$nombre]['partidas'] = ($total[$nombre]['partidas'] ?? 0) + (int) $stats['partidas'];
                $total[$nombre]['importe'] = (string) BigDecimal::of($total[$nombre]['importe'] ?? '0.00')
                    ->plus((string) $stats['importe'])->toScale(2);
            }
        }

        return $total;
    }

    /**
     * Combina conteos simples [clave => int] de GADIT y GADIT 2.
     *
     * @param  array<string, mixed>  $resultados
     * @return array<string, int>
     */
    private function combinarConteos(array $resultados, string $clave): array
    {
        $total = [];
        foreach (['gadit', 'gadit2'] as $hoja) {
            foreach ($resultados[$hoja][$clave] ?? [] as $etiq => $cnt) {
                $total[$etiq] = ($total[$etiq] ?? 0) + (int) $cnt;
            }
        }

        return $total;
    }
}
