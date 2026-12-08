<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Rendimiento');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/** Añade las tres anclas que valida ImportarConcentrado a una hoja CONCENTRADO. */
function anclarConcentrado(Worksheet $ws): void
{
    $ws->setCellValue('C1', 'No PEDIDO');
    $ws->setCellValue('C3', 'CLIENTE');
    $ws->setCellValue('C5', 'FECHA');
    $ws->setCellValue('D5', 'FAC');
}

// Helpers compartidos de las pruebas: un archivo por tema en tests/Helpers, cargado una sola vez aquí
// para que dos archivos de prueba no declaren la misma función global (Fatal: Cannot redeclare).
foreach (glob(__DIR__.'/Helpers/*.php') ?: [] as $archivo) {
    require_once $archivo;
}
