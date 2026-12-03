<?php

namespace App\Console\Commands;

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
        $errores = [];

        DB::beginTransaction();
        try {
            // shortcut: procesamiento de partidas va en GAD-80 (GADIT/GADIT 2) y GAD-81 (CONCENTRADO)
            $errores = array_merge(
                $errores,
                $this->procesarGadit($hojas['gadit']),
                $this->procesarGadit2($hojas['gadit2']),
                $this->procesarConcentrado($hojas['concentrado']),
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

        $this->emitirReporte(basename($ruta), $sha256, $simular, $errores);
        $this->guardarJson(basename($ruta), $sha256, $simular, $errores);

        return $errores ? self::FAILURE : self::SUCCESS;
    }

    // ── stubs ─────────────────────────────────────────────────────────────────

    /**
     * @param  list<list<mixed>>  $filas
     * @return list<string>
     */
    private function procesarGadit(array $filas): array
    {
        return [];
    }

    /**
     * @param  list<list<mixed>>  $filas
     * @return list<string>
     */
    private function procesarGadit2(array $filas): array
    {
        return [];
    }

    /**
     * @param  list<list<mixed>>  $filas
     * @return list<string>
     */
    private function procesarConcentrado(array $filas): array
    {
        return [];
    }

    // ── salida ────────────────────────────────────────────────────────────────

    /** @param list<string> $errores */
    private function emitirReporte(string $nombre, string $sha256, bool $simular, array $errores): void
    {
        $modo = $simular ? 'simulacro' : 'real';
        $this->info("Archivo : {$nombre}");
        $this->info("SHA-256 : {$sha256}");
        $this->info("Modo    : {$modo}");

        if ($errores) {
            $this->error('Errores encontrados:');
            foreach ($errores as $e) {
                $this->line("  • {$e}");
            }
        } else {
            $this->info($simular ? 'Sin errores (no se guardaron cambios).' : 'Importación completada.');
        }
    }

    /** @param list<string> $errores */
    private function guardarJson(string $nombre, string $sha256, bool $simular, array $errores): void
    {
        $ts = now()->format('Ymd-His');
        $sufijo = $simular ? '-simulacro' : '';
        $archivo = "importaciones/{$ts}{$sufijo}.json";

        Storage::put($archivo, (string) json_encode([
            'archivo' => $nombre,
            'sha256' => $sha256,
            'modo' => $simular ? 'simulacro' : 'real',
            'fecha' => now()->toIso8601String(),
            'errores' => $errores,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
}
