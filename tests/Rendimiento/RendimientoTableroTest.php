<?php

use App\Enums\RolUsuario;
use App\Models\Usuario;
use Database\Seeders\CatalogosBaseSeeder;
use Illuminate\Support\Facades\DB;

// RNF-02: tablero responde en ≤2 s con ≤20 consultas y las vistas usan índice (no full scan).
// Correr con: RUN_PERF=1 php artisan test --group=rendimiento

it('RNF-02: RF-60 tablero con 100 000 gastos: ≤2 s y ≤20 consultas', function () {
    $this->seed(CatalogosBaseSeeder::class);
    sembrar100kGastos();

    // Admin = tablero completo sin filtro de periodo (todo el tiempo = carga máxima).
    $admin = Usuario::factory()->create(['rol' => RolUsuario::Admin]);
    $this->actingAs($admin);

    DB::enableQueryLog();
    $t0 = microtime(true);
    $this->get('/tablero')->assertOk();
    $t1 = microtime(true);
    $q = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($t1 - $t0)->toBeLessThan(2.0, sprintf('RF-60: %d ms (límite 2 000 ms)', (int) (($t1 - $t0) * 1_000)));
    expect($q)->toBeLessThanOrEqual(20, "RF-60: {$q} consultas (límite 20)");
})->group('rendimiento')->skip(fn () => ! env('RUN_PERF'), 'requiere RUN_PERF=1');

it('RNF-02: v_gastos_semana usa ix_gastos_semana con filtro de semana y no hace full scan', function () {
    $this->seed(CatalogosBaseSeeder::class);
    sembrar100kGastos();

    // EXPLAIN debe mostrar un acceso de rango (range/ref) en gastos, no un full scan (ALL).
    $plan = collect(DB::select('EXPLAIN SELECT * FROM v_gastos_semana WHERE semana_iso BETWEEN 202401 AND 202452'));

    $fullScan = $plan->contains(
        fn ($r) => ($r->type ?? '') === 'ALL' && preg_match('/^g$|gastos/', (string) ($r->table ?? ''))
    );

    expect($fullScan)->toBeFalse('v_gastos_semana: MySQL hace full scan de gastos con filtro de semana_iso; revisa ix_gastos_semana');
})->group('rendimiento')->skip(fn () => ! env('RUN_PERF'), 'requiere RUN_PERF=1');
