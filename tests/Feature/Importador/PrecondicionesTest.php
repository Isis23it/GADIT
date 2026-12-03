<?php

use App\Actions\Importacion\VerificarPrecondiciones;
use App\Models\Categoria;
use App\Models\Cuenta;
use App\Models\Persona;
use Database\Seeders\CatalogosBaseSeeder;
use Illuminate\Support\Facades\DB;

it('IMP-01: retorna vacío cuando existen todas las precondiciones', function () {
    $this->seed(CatalogosBaseSeeder::class);

    expect((new VerificarPrecondiciones)->handle())->toBeEmpty();
});

it('IMP-01: lista faltantes cuando la base está vacía', function () {
    $faltantes = (new VerificarPrecondiciones)->handle();

    expect($faltantes)->not->toBeEmpty();

    $tipos = collect($faltantes)->map(fn ($f) => explode(':', $f)[0])->unique()->sort()->values()->all();

    expect($tipos)->toBe(['Categoría', 'Cuenta', 'Persona socio']);
});

it('IMP-01: reporta exactamente las cuentas faltantes', function () {
    $this->seed(CatalogosBaseSeeder::class);

    Cuenta::where('nombre', 'Caja GPE')->delete();

    $faltantes = collect((new VerificarPrecondiciones)->handle());

    expect($faltantes->filter(fn ($f) => str_starts_with($f, 'Cuenta:'))->values()->all())
        ->toBe(['Cuenta: Caja GPE']);
});

it('IMP-01: reporta exactamente las categorías faltantes', function () {
    $this->seed(CatalogosBaseSeeder::class);

    Categoria::where('nombre', 'CONCRETO')->delete();

    $faltantes = collect((new VerificarPrecondiciones)->handle());

    expect($faltantes->filter(fn ($f) => str_starts_with($f, 'Categoría:'))->values()->all())
        ->toBe(['Categoría: CONCRETO']);
});

it('IMP-01: reporta exactamente los socios faltantes', function () {
    $this->seed(CatalogosBaseSeeder::class);

    $id = (int) Persona::where('nombre', 'Álvaro')->value('id');
    DB::table('esquema_reparto_socios')->where('persona_id', $id)->delete();
    Persona::where('nombre', 'Álvaro')->delete();

    $faltantes = collect((new VerificarPrecondiciones)->handle());

    expect($faltantes->filter(fn ($f) => str_starts_with($f, 'Persona socio:'))->values()->all())
        ->toBe(['Persona socio: Álvaro']);
});

it('IMP-01: detecta IVA faltante aunque no tenga etiquetas en el Excel', function () {
    $this->seed(CatalogosBaseSeeder::class);

    Categoria::where('nombre', 'IVA')->delete();

    $faltantes = collect((new VerificarPrecondiciones)->handle());

    expect($faltantes->filter(fn ($f) => str_starts_with($f, 'Categoría:'))->values()->all())
        ->toBe(['Categoría: IVA']);
});

// Consistencia de config — IMP-09 no toca la BD; IMP-10 e IMP-11 verifican contra el seeder.

it('IMP-09: cada valor de config categorias apunta a un nombre en categorias_requeridas', function () {
    $destinos = config('importacion.categorias');
    $requeridas = config('importacion.categorias_requeridas');

    $huerfanos = array_diff(array_unique(array_values($destinos)), $requeridas);

    expect($huerfanos)->toBeEmpty();
});

it('IMP-10: cada cuenta destino de responsables existe y está activa tras el seeder', function () {
    $this->seed(CatalogosBaseSeeder::class);

    $destinos = array_unique(array_values(config('importacion.responsables')));

    foreach ($destinos as $nombre) {
        expect(Cuenta::where('nombre', $nombre)->where('activa', true)->exists())
            ->toBeTrue("Cuenta «{$nombre}» no existe o está inactiva");
    }
});

it('IMP-11: cada persona socio destino de socios_utilidad existe y está activa tras el seeder', function () {
    $this->seed(CatalogosBaseSeeder::class);

    $destinos = array_unique(array_values(config('importacion.socios_utilidad')));

    foreach ($destinos as $nombre) {
        expect(Persona::where('nombre', $nombre)->where('es_socio', true)->where('activo', true)->exists())
            ->toBeTrue("Persona socio «{$nombre}» no existe o está inactiva");
    }
});

it('IMP-01: una cuenta desactivada cuenta como faltante', function () {
    $this->seed(CatalogosBaseSeeder::class);

    Cuenta::where('nombre', 'Caja GPE')->update(['activa' => false]);

    $faltantes = collect((new VerificarPrecondiciones)->handle());

    expect($faltantes->filter(fn ($f) => str_starts_with($f, 'Cuenta:'))->values()->all())
        ->toBe(['Cuenta: Caja GPE']);
});

it('IMP-01: una categoría desactivada cuenta como faltante', function () {
    $this->seed(CatalogosBaseSeeder::class);

    Categoria::where('nombre', 'CONCRETO')->update(['activa' => false]);

    $faltantes = collect((new VerificarPrecondiciones)->handle());

    expect($faltantes->filter(fn ($f) => str_starts_with($f, 'Categoría:'))->values()->all())
        ->toBe(['Categoría: CONCRETO']);
});

it('IMP-01: una persona socia desactivada cuenta como faltante', function () {
    $this->seed(CatalogosBaseSeeder::class);

    Persona::where('nombre', 'Álvaro')->update(['activo' => false]);

    $faltantes = collect((new VerificarPrecondiciones)->handle());

    expect($faltantes->filter(fn ($f) => str_starts_with($f, 'Persona socio:'))->values()->all())
        ->toBe(['Persona socio: Álvaro']);
});
