<?php

use App\Enums\RolUsuario;
use App\Models\Factura;
use App\Models\Usuario;
use Database\Seeders\CatalogosBaseSeeder;
use Illuminate\Support\Facades\DB;

// RNF-01: listados de gastos y facturas responden en ≤1 s p95 con ≤12 consultas, sin cargas perezosas.
// Correr con: RUN_PERF=1 php artisan test --group=rendimiento
// La inserción de 100 000 registros lleva ~15 s por prueba; no se incluye en la corrida de CI.

it('RNF-01: RF-31 lista de gastos con 100 000 registros: p95 ≤1 s y ≤12 consultas', function () {
    $this->seed(CatalogosBaseSeeder::class);
    sembrar100kGastos();

    $admin = Usuario::factory()->create(['rol' => RolUsuario::Admin]);
    $this->actingAs($admin);

    // Calentamiento: descarta compilación de Blade y warm-up de caché de rutas
    $this->get('/gastos')->assertOk();

    // 15 mediciones → p95 (elimina el outlier de la primera petición en frío)
    $tiempos = [];
    for ($i = 0; $i < 15; $i++) {
        $t0 = microtime(true);
        $this->get('/gastos')->assertOk();
        $tiempos[] = microtime(true) - $t0;
    }
    sort($tiempos);
    $p95 = $tiempos[(int) ceil(0.95 * count($tiempos)) - 1];

    // Consultas: medición separada para no contaminar los tiempos con el overhead del log
    DB::enableQueryLog();
    $this->get('/gastos')->assertOk();
    $q = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($p95)->toBeLessThan(1.0, sprintf('RF-31 p95: %d ms (límite 1 000 ms)', (int) ($p95 * 1_000)));
    expect($q)->toBeLessThanOrEqual(12, "RF-31: {$q} consultas (límite 12)");
})->group('rendimiento')->skip(fn () => ! env('RUN_PERF'), 'requiere RUN_PERF=1');

it('RNF-01: RF-42 lista de facturas con 100 000 gastos y facturas reales: p95 ≤1 s y ≤12 consultas', function () {
    $this->seed(CatalogosBaseSeeder::class);
    sembrar100kGastos();
    Factura::factory()->count(25)->create();

    $admin = Usuario::factory()->create(['rol' => RolUsuario::Admin]);
    $this->actingAs($admin);

    $this->get('/facturas')->assertOk(); // calentamiento

    $tiempos = [];
    for ($i = 0; $i < 15; $i++) {
        $t0 = microtime(true);
        $this->get('/facturas')->assertOk();
        $tiempos[] = microtime(true) - $t0;
    }
    sort($tiempos);
    $p95 = $tiempos[(int) ceil(0.95 * count($tiempos)) - 1];

    DB::enableQueryLog();
    $this->get('/facturas')->assertOk();
    $q = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($p95)->toBeLessThan(1.0, sprintf('RF-42 p95: %d ms (límite 1 000 ms)', (int) ($p95 * 1_000)));
    expect($q)->toBeLessThanOrEqual(12, "RF-42: {$q} consultas (límite 12)");
})->group('rendimiento')->skip(fn () => ! env('RUN_PERF'), 'requiere RUN_PERF=1');
