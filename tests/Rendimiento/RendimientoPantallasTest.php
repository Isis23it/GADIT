<?php

use App\Enums\RolUsuario;
use App\Models\Usuario;
use Database\Seeders\CatalogosBaseSeeder;
use Illuminate\Support\Facades\DB;

// RNF-01: listados de gastos y facturas responden en ≤1 s con ≤12 consultas, sin cargas perezosas.
// Correr con: RUN_PERF=1 php artisan test --group=rendimiento
// La inserción de 100 000 registros lleva ~15 s por prueba; no se incluye en la corrida de CI.

it('RNF-01: RF-31 lista de gastos con 100 000 registros: ≤1 s y ≤12 consultas', function () {
    $this->seed(CatalogosBaseSeeder::class);
    sembrar100kGastos();

    $admin = Usuario::factory()->create(['rol' => RolUsuario::Admin]);
    $this->actingAs($admin);

    DB::enableQueryLog();
    $t0 = microtime(true);
    $this->get('/gastos')->assertOk();
    $t1 = microtime(true);
    $q = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($t1 - $t0)->toBeLessThan(1.0, sprintf('RF-31: %d ms (límite 1 000 ms)', (int) (($t1 - $t0) * 1_000)));
    expect($q)->toBeLessThanOrEqual(12, "RF-31: {$q} consultas (límite 12)");
})->group('rendimiento')->skip(fn () => ! env('RUN_PERF'), 'requiere RUN_PERF=1');

it('RNF-01: RF-42 lista de facturas con 100 000 gastos en BD: ≤1 s y ≤12 consultas', function () {
    $this->seed(CatalogosBaseSeeder::class);
    sembrar100kGastos();

    $admin = Usuario::factory()->create(['rol' => RolUsuario::Admin]);
    $this->actingAs($admin);

    DB::enableQueryLog();
    $t0 = microtime(true);
    $this->get('/facturas')->assertOk();
    $t1 = microtime(true);
    $q = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($t1 - $t0)->toBeLessThan(1.0, sprintf('RF-42: %d ms (límite 1 000 ms)', (int) (($t1 - $t0) * 1_000)));
    expect($q)->toBeLessThanOrEqual(12, "RF-42: {$q} consultas (límite 12)");
})->group('rendimiento')->skip(fn () => ! env('RUN_PERF'), 'requiere RUN_PERF=1');
