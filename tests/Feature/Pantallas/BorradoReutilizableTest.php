<?php

use App\Enums\AccionBitacora;
use App\Models\Bitacora;
use App\Models\Gasto;
use App\Models\Usuario;
use Illuminate\Support\Facades\Gate;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\Fixtures\BorradoDePrueba;

it('RN-20: solo el admin elimina y restaura gastos', function () {
    $gasto = Gasto::factory()->create();

    expect(Usuario::factory()->admin()->create()->can('delete', $gasto))->toBeTrue()
        ->and(Usuario::factory()->admin()->create()->can('restore', $gasto))->toBeTrue()
        ->and(Usuario::factory()->create()->can('delete', $gasto))->toBeFalse()
        ->and(Usuario::factory()->create()->can('restore', $gasto))->toBeFalse()
        ->and(Usuario::factory()->consulta()->create()->can('delete', $gasto))->toBeFalse()
        ->and(Usuario::factory()->consulta()->create()->can('restore', $gasto))->toBeFalse();
});

it('RF-06: borrar elimina el registro, guarda el motivo y avisa «Eliminado» con «Deshacer»', function () {
    $admin = Usuario::factory()->admin()->create();
    $gasto = Gasto::factory()->create();

    Livewire::actingAs($admin)->test(BorradoDePrueba::class)
        ->set('motivo', 'Captura duplicada')
        ->call('eliminar', $gasto->id)
        ->assertSet('motivo', null)
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Eliminado', enlace: 'Deshacer', evento: 'deshacer-borrado', datos: ['id' => $gasto->id])
        ->assertDispatched('cerrar-modal', nombre: 'borrar');

    $bitacora = Bitacora::where('tabla', 'gastos')
        ->where('registro_id', $gasto->id)
        ->where('accion', AccionBitacora::Eliminar)
        ->first();

    expect(Gasto::find($gasto->id))->toBeNull()
        ->and($bitacora->despues)->toBe(['motivo' => 'Captura duplicada']);
});

it('RN-20: quien no puede borrar recibe 403 y el registro sigue ahí', function () {
    $captura = Usuario::factory()->create();
    $gasto = Gasto::factory()->create();

    Livewire::actingAs($captura)->test(BorradoDePrueba::class)
        ->call('eliminar', $gasto->id)
        ->assertForbidden();

    expect(Gasto::find($gasto->id))->not->toBeNull();
});

it('RF-06: si el rol no puede restaurar, el aviso no ofrece «Deshacer»', function () {
    Gate::before(fn ($usuario, string $habilidad) => $habilidad === 'restore' ? false : null);
    $admin = Usuario::factory()->admin()->create();
    $gasto = Gasto::factory()->create();

    Livewire::actingAs($admin)->test(BorradoDePrueba::class)
        ->call('eliminar', $gasto->id)
        ->assertDispatched('aviso', fn (string $evento, array $params) => $params['mensaje'] === 'Eliminado'
            && ! array_key_exists('enlace', $params));
});

it('RF-06: «Deshacer» restaura el registro recién borrado', function () {
    $admin = Usuario::factory()->admin()->create();
    $gasto = Gasto::factory()->create();

    Livewire::actingAs($admin)->test(BorradoDePrueba::class)
        ->call('eliminar', $gasto->id)
        ->call('deshacer', $gasto->id)
        ->assertSet('borrados', [])
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Restaurado');

    expect(Gasto::find($gasto->id))->not->toBeNull();
});

it('RF-06: dos borrados seguidos conservan cada uno su «Deshacer»', function () {
    $admin = Usuario::factory()->admin()->create();
    [$a, $b] = [Gasto::factory()->create(), Gasto::factory()->create()];

    Livewire::actingAs($admin)->test(BorradoDePrueba::class)
        ->call('eliminar', $a->id)
        ->call('eliminar', $b->id)
        ->call('deshacer', $a->id);

    expect(Gasto::find($a->id))->not->toBeNull()
        ->and(Gasto::find($b->id))->toBeNull();
});

it('RF-06: «Deshacer» ignora un id que no se acaba de borrar', function () {
    $admin = Usuario::factory()->admin()->create();
    $gasto = Gasto::factory()->create();
    $gasto->delete();

    Livewire::actingAs($admin)->test(BorradoDePrueba::class)
        ->call('deshacer', $gasto->id);

    expect(Gasto::find($gasto->id))->toBeNull();
});

it('RN-20: llamar «Deshacer» sin permiso de restaurar da 403 y no restaura', function () {
    Gate::before(fn ($usuario, string $habilidad) => $habilidad === 'restore' ? false : null);
    $admin = Usuario::factory()->admin()->create();
    $gasto = Gasto::factory()->create();

    Livewire::actingAs($admin)->test(BorradoDePrueba::class)
        ->call('eliminar', $gasto->id)
        ->call('deshacer', $gasto->id)
        ->assertForbidden();

    expect(Gasto::find($gasto->id))->toBeNull();
});

it('RF-06: el cliente no puede escribir la lista de borrados', function () {
    $admin = Usuario::factory()->admin()->create();

    expect(fn () => Livewire::actingAs($admin)->test(BorradoDePrueba::class)->set('borrados', [1]))
        ->toThrow(CannotUpdateLockedPropertyException::class);
});

it('RF-06: una regla de negocio al borrar se muestra y no borra ni avisa', function () {
    $admin = Usuario::factory()->admin()->create();
    $gasto = Gasto::factory()->create();

    Livewire::actingAs($admin)->test(BorradoDePrueba::class)
        ->set('mensajeRegla', 'No se borra una cuenta por pagar con pagos activos')
        ->call('eliminar', $gasto->id)
        ->assertSet('errorBorrado', 'No se borra una cuenta por pagar con pagos activos')
        ->assertNotDispatched('aviso');

    expect(Gasto::find($gasto->id))->not->toBeNull();
});

it('RF-06: el modal enlaza el motivo con el componente', function () {
    $admin = Usuario::factory()->admin()->create();

    Livewire::actingAs($admin)->test(BorradoDePrueba::class)
        ->assertSeeHtml('wire:model="motivo"');
});
