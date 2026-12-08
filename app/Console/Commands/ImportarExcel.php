<?php

namespace App\Console\Commands;

use App\Actions\Importacion\ImportarConcentrado;
use App\Actions\Importacion\ImportarGastos;
use App\Actions\Importacion\LeerHojasExcel;
use App\Actions\Importacion\VerificarPrecondiciones;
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
                DB::commit();
            }
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        $this->emitirReporte(basename($ruta), $sha256, $simular, $resultados);
        $this->guardarJson(basename($ruta), $sha256, $simular, $resultados);

        return $errores ? self::FAILURE : self::SUCCESS;
    }

    // ── procesadores ─────────────────────────────────────────────────────────

    /**
     * @param  list<list<mixed>>  $filas
     * @return array{importados: int, ya_existentes: int, errores: list<string>, total_excel: string|null, sin_mapear: array<string, int>}
     */
    private function procesarGadit(array $filas): array
    {
        return (new ImportarGastos)->handle('GADIT', $filas);
    }

    /**
     * @param  list<list<mixed>>  $filas
     * @return array{importados: int, ya_existentes: int, errores: list<string>, total_excel: string|null, sin_mapear: array<string, int>}
     */
    private function procesarGadit2(array $filas): array
    {
        return (new ImportarGastos)->handle('GADIT 2', $filas);
    }

    /**
     * @param  list<list<mixed>>  $filas
     * @return array{importados: int, ya_existentes: int, errores: list<string>, total_excel: string|null, sin_mapear: array<string, int>}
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

    /** @param array<string, array{importados: int, ya_existentes: int, errores: list<string>, total_excel: string|null, sin_mapear: array<string, int>}> $resultados */
    private function emitirReporte(string $nombre, string $sha256, bool $simular, array $resultados): void
    {
        $modo = $simular ? 'simulacro' : 'real';
        $this->info("Archivo : {$nombre}");
        $this->info("SHA-256 : {$sha256}");
        $this->info("Modo    : {$modo}");
        $this->line('');

        $etiquetasSinMapear = [];

        foreach (['gadit' => 'GADIT', 'gadit2' => 'GADIT 2', 'concentrado' => 'CONCENTRADO'] as $clave => $etiqueta) {
            $r = $resultados[$clave] ?? [];
            $imp = $r['importados'] ?? 0;
            $ya = $r['ya_existentes'] ?? 0;
            $err = count($r['errores'] ?? []);
            $this->line(sprintf('  [%-11s] importados: %4d  ya existentes: %4d  errores: %d', $etiqueta, $imp, $ya, $err));

            foreach ($r['sin_mapear'] ?? [] as $etiq => $cnt) {
                $etiquetasSinMapear[$etiq] = ($etiquetasSinMapear[$etiq] ?? 0) + $cnt;
            }
        }

        if ($etiquetasSinMapear) {
            $this->line('');
            $this->warn('Etiquetas de categoría sin mapear (IMP-09):');
            foreach ($etiquetasSinMapear as $etiq => $cnt) {
                $this->line("  {$etiq}: {$cnt} ".($cnt === 1 ? 'partida' : 'partidas'));
            }
        }

        $erroresTodos = array_merge(
            $resultados['gadit']['errores'] ?? [],
            $resultados['gadit2']['errores'] ?? [],
            $resultados['concentrado']['errores'] ?? [],
        );

        if ($erroresTodos) {
            $this->line('');
            $this->error('Errores encontrados:');
            foreach ($erroresTodos as $e) {
                $this->line("  • {$e}");
            }
        } else {
            $this->line('');
            $this->info($simular ? 'Sin errores (no se guardaron cambios).' : 'Importación completada.');
        }
    }

    /** @param array<string, array{importados: int, ya_existentes: int, errores: list<string>, total_excel: string|null, sin_mapear: array<string, int>}> $resultados */
    private function guardarJson(string $nombre, string $sha256, bool $simular, array $resultados): void
    {
        $ts = now()->format('Ymd-His');
        $sufijo = $simular ? '-simulacro' : '';
        $archivo = "importaciones/{$ts}{$sufijo}.json";

        $erroresTodos = array_merge(
            $resultados['gadit']['errores'] ?? [],
            $resultados['gadit2']['errores'] ?? [],
            $resultados['concentrado']['errores'] ?? [],
        );

        Storage::put($archivo, (string) json_encode([
            'archivo' => $nombre,
            'sha256' => $sha256,
            'modo' => $simular ? 'simulacro' : 'real',
            'fecha' => now()->toIso8601String(),
            'gadit' => [
                'importados' => $resultados['gadit']['importados'] ?? 0,
                'ya_existentes' => $resultados['gadit']['ya_existentes'] ?? 0,
                'sin_mapear' => $resultados['gadit']['sin_mapear'] ?? [],
            ],
            'gadit2' => [
                'importados' => $resultados['gadit2']['importados'] ?? 0,
                'ya_existentes' => $resultados['gadit2']['ya_existentes'] ?? 0,
                'sin_mapear' => $resultados['gadit2']['sin_mapear'] ?? [],
            ],
            'errores' => $erroresTodos,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
}
