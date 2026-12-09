<?php

use App\Enums\RolUsuario;
use App\Models\Usuario;
use Database\Seeders\CatalogosBaseSeeder;
use Illuminate\Support\Facades\DB;

// RNF-02: tablero responde en ≤2 s p95 con ≤20 consultas y las vistas usan índice (no full scan).
// Correr con: RUN_PERF=1 php artisan test --group=rendimiento

it('RNF-02: RF-60 tablero con 100 000 gastos: p95 ≤2 s y ≤20 consultas', function () {
    $this->seed(CatalogosBaseSeeder::class);
    sembrar100kGastos();

    // Admin = tablero completo sin filtro de periodo (todo el tiempo = carga máxima).
    $admin = Usuario::factory()->create(['rol' => RolUsuario::Admin]);
    $this->actingAs($admin);

    $this->get('/tablero')->assertOk(); // calentamiento

    $tiempos = [];
    for ($i = 0; $i < 15; $i++) {
        $t0 = microtime(true);
        $this->get('/tablero')->assertOk();
        $tiempos[] = microtime(true) - $t0;
    }
    sort($tiempos);
    $p95 = $tiempos[(int) ceil(0.95 * count($tiempos)) - 1];

    DB::enableQueryLog();
    $this->get('/tablero')->assertOk();
    $q = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($p95)->toBeLessThan(2.0, sprintf('RF-60 p95: %d ms (límite 2 000 ms)', (int) ($p95 * 1_000)));
    expect($q)->toBeLessThanOrEqual(20, "RF-60: {$q} consultas (límite 20)");
})->group('rendimiento')->skip(fn () => ! env('RUN_PERF'), 'requiere RUN_PERF=1');

it('RNF-02: v_gastos_semana usa ix_gastos_semana con rango corto y no hace full scan', function () {
    $this->seed(CatalogosBaseSeeder::class);
    sembrar100kGastos();

    // Rango corto (2 semanas) para que MySQL no pueda justificar full scan por volumen de filas.
    // El año completo 2024 = ~20 % de las filas (5 años), y el optimizador podría preferir ALL.
    $plan = collect(DB::select('EXPLAIN SELECT * FROM v_gastos_semana WHERE semana_iso BETWEEN 202405 AND 202406'));

    $fullScan = $plan->contains(
        fn ($r) => ($r->type ?? '') === 'ALL' && preg_match('/^g$|gastos/', (string) ($r->table ?? ''))
    );

    expect($fullScan)->toBeFalse('v_gastos_semana: MySQL hace full scan de gastos con filtro de semana_iso; revisa ix_gastos_semana');
})->group('rendimiento')->skip(fn () => ! env('RUN_PERF'), 'requiere RUN_PERF=1');

it('RNF-02: v_gastos_categoria con 100 000 gastos: consulta directa ≤2 s', function () {
    $this->seed(CatalogosBaseSeeder::class);
    sembrar100kGastos();

    // La vista agrega sin filtro de fecha, así que siempre recorre todos los gastos.
    // No se puede exigir que evite full scan; RNF-02 pide que responda en ≤2 s.
    DB::select('SELECT * FROM v_gastos_categoria'); // calentamiento

    $tiempos = [];
    for ($i = 0; $i < 15; $i++) {
        $t0 = microtime(true);
        DB::select('SELECT * FROM v_gastos_categoria');
        $tiempos[] = microtime(true) - $t0;
    }
    sort($tiempos);
    $p95 = $tiempos[(int) ceil(0.95 * count($tiempos)) - 1];

    expect($p95)->toBeLessThan(2.0, sprintf('v_gastos_categoria p95: %d ms (límite 2 000 ms)', (int) ($p95 * 1_000)));
})->group('rendimiento')->skip(fn () => ! env('RUN_PERF'), 'requiere RUN_PERF=1');
