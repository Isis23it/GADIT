<?php

use App\Enums\AccionBitacora;
use App\Livewire\Adjuntos\Adjuntos;
use App\Models\Adjunto;
use App\Models\Bitacora;
use App\Models\Gasto;
use App\Models\Usuario;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(fn () => Storage::fake('local'));

function adjuntosDeGasto(Gasto $gasto, ?Usuario $usuario = null): Testable
{
    return Livewire::actingAs($usuario ?? Usuario::factory()->create())
        ->test(Adjuntos::class, ['entidad' => 'gasto', 'registroId' => $gasto->id]);
}

it('RF-34: sube varios archivos válidos con nombre UUID y avisa «Guardado»', function () {
    $captura = Usuario::factory()->create();
    $gasto = Gasto::factory()->create();

    adjuntosDeGasto($gasto, $captura)
        ->set('archivos', [
            UploadedFile::fake()->create('Factura enero 2024.pdf', 200, 'application/pdf'),
            UploadedFile::fake()->create('foto.png', 100, 'image/png'),
            UploadedFile::fake()->create('cfdi.xml', 10, 'text/xml'),
        ])
        ->assertHasNoErrors()
        ->assertSet('archivos', [])
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Guardado');

    $adjuntos = Adjunto::where('entidad', 'gasto')->where('entidad_id', $gasto->id)->orderBy('id')->get();

    expect($adjuntos)->toHaveCount(3)
        ->and($adjuntos[0]->nombre)->toBe('Factura enero 2024.pdf')
        ->and($adjuntos[0]->mime)->toBe('application/pdf')
        ->and($adjuntos[0]->subido_por)->toBe($captura->id)
        ->and($adjuntos[0]->ruta)->toMatch('#^adjuntos/gasto/'.$gasto->id.'/[0-9a-f-]{36}\.pdf$#')
        ->and($adjuntos[1]->ruta)->toEndWith('.png')
        ->and($adjuntos[2]->ruta)->toEndWith('.xml');

    Storage::disk('local')->assertExists($adjuntos[0]->ruta);
});

it('RN-21: subir un adjunto deja entrada Crear en bitácora', function () {
    $gasto = Gasto::factory()->create();

    adjuntosDeGasto($gasto)->set('archivos', [UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')]);

    $adjunto = Adjunto::where('entidad_id', $gasto->id)->first();

    expect(Bitacora::where('tabla', 'adjuntos')->where('registro_id', $adjunto->id)->where('accion', AccionBitacora::Crear)->exists())->toBeTrue();
});

it('SEG-08: el tipo se valida por el contenido, no por la extensión', function () {
    $gasto = Gasto::factory()->create();

    adjuntosDeGasto($gasto)
        ->set('archivos', [UploadedFile::fake()->create('malo.pdf', 10, 'application/x-sh')])
        ->assertHasErrors('archivos')
        ->assertSet('archivos', []);

    expect(Adjunto::count())->toBe(0)
        ->and(Storage::disk('local')->allFiles('adjuntos'))->toBe([]);
});

it('RF-34: rechaza los tipos que no son PDF, XML, JPG, JPEG o PNG', function () {
    $gasto = Gasto::factory()->create();

    adjuntosDeGasto($gasto)
        ->set('archivos', [UploadedFile::fake()->create('programa.exe', 10, 'application/x-msdownload')])
        ->assertHasErrors('archivos');

    expect(Adjunto::count())->toBe(0);
});

it('RF-34: rechaza un archivo de más de 10 MB', function () {
    $gasto = Gasto::factory()->create();

    adjuntosDeGasto($gasto)
        ->set('archivos', [UploadedFile::fake()->create('grande.pdf', 10241, 'application/pdf')])
        ->assertHasErrors('archivos');

    expect(Adjunto::count())->toBe(0);
});

it('RF-34: un registro admite hasta 10 adjuntos', function () {
    $gasto = Gasto::factory()->create();
    Adjunto::factory()->count(9)->create(['entidad_id' => $gasto->id]);

    adjuntosDeGasto($gasto)
        ->set('archivos', [UploadedFile::fake()->create('decimo.pdf', 10, 'application/pdf')])
        ->assertHasNoErrors();

    expect(Adjunto::where('entidad_id', $gasto->id)->count())->toBe(10);

    adjuntosDeGasto($gasto)
        ->set('archivos', [UploadedFile::fake()->create('once.pdf', 10, 'application/pdf')])
        ->assertHasErrors('archivos');

    expect(Adjunto::where('entidad_id', $gasto->id)->count())->toBe(10);
});

it('RF-34: quien no puede editar el registro recibe 403 al subir', function () {
    $gasto = Gasto::factory()->create();

    adjuntosDeGasto($gasto, Usuario::factory()->consulta()->create())
        ->set('archivos', [UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')])
        ->assertForbidden();

    expect(Adjunto::count())->toBe(0);
});

it('RF-34: el admin borra un adjunto con confirmación, se va el archivo y queda en bitácora', function () {
    $gasto = Gasto::factory()->create();
    $adjunto = Adjunto::factory()->create(['entidad_id' => $gasto->id, 'nombre' => 'recibo.pdf']);
    Storage::disk('local')->put($adjunto->ruta, 'contenido');

    adjuntosDeGasto($gasto, Usuario::factory()->admin()->create())
        ->call('pedirBorrar', $adjunto->id)
        ->assertSet('borrarNombre', 'recibo.pdf')
        ->assertDispatched('abrir-modal', nombre: 'borrar-adjunto')
        ->call('eliminar')
        ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Eliminado')
        ->assertDispatched('cerrar-modal', nombre: 'borrar-adjunto');

    expect(Adjunto::find($adjunto->id))->toBeNull()
        ->and(Bitacora::where('tabla', 'adjuntos')->where('registro_id', $adjunto->id)->where('accion', AccionBitacora::Eliminar)->exists())->toBeTrue();

    Storage::disk('local')->assertMissing($adjunto->ruta);
});

it('RF-34: captura no puede borrar adjuntos', function () {
    $gasto = Gasto::factory()->create();
    $adjunto = Adjunto::factory()->create(['entidad_id' => $gasto->id]);

    adjuntosDeGasto($gasto)
        ->call('pedirBorrar', $adjunto->id)
        ->assertForbidden();

    expect(Adjunto::find($adjunto->id))->not->toBeNull();
});

it('SEG-08: no se puede borrar el adjunto de otro registro', function () {
    $gasto = Gasto::factory()->create();
    $ajeno = Adjunto::factory()->create(['entidad_id' => Gasto::factory()->create()->id]);

    adjuntosDeGasto($gasto, Usuario::factory()->admin()->create())
        ->call('pedirBorrar', $ajeno->id)
        ->assertNotFound();

    expect(Adjunto::find($ajeno->id))->not->toBeNull();
});

it('RF-34: el cliente no puede cambiar la entidad, el registro ni el adjunto a borrar', function () {
    $gasto = Gasto::factory()->create();

    foreach ([['entidad', 'factura'], ['registroId', 99], ['borrarId', 1], ['borrarNombre', 'x']] as [$propiedad, $valor]) {
        expect(fn () => adjuntosDeGasto($gasto)->set($propiedad, $valor))
            ->toThrow(CannotUpdateLockedPropertyException::class);
    }
});

it('RF-34: una entidad desconocida responde 404', function () {
    Livewire::actingAs(Usuario::factory()->create())
        ->test(Adjuntos::class, ['entidad' => 'factura', 'registroId' => 1])
        ->assertNotFound();
});

it('RF-34: quien puede subir ve la zona de arrastre y «Tomar foto» con la cámara trasera', function () {
    adjuntosDeGasto(Gasto::factory()->create())
        ->assertSee('Arrastra archivos aquí')
        ->assertSee('Tomar foto')
        ->assertSeeHtml('capture="environment"')
        ->assertSeeHtml('multiple');
});

it('RF-34: consulta solo ve la lista, con enlace al visor, sin subir ni borrar', function () {
    $gasto = Gasto::factory()->create();
    $adjunto = Adjunto::factory()->create(['entidad_id' => $gasto->id, 'nombre' => 'recibo.pdf']);

    adjuntosDeGasto($gasto, Usuario::factory()->consulta()->create())
        ->assertSee('recibo.pdf')
        ->assertSeeHtml(route('adjuntos.descargar', $adjunto))
        ->assertDontSee('Tomar foto')
        ->assertDontSeeHtml('wire:click="pedirBorrar');
});

it('RF-34: el admin ve el botón para eliminar cada adjunto', function () {
    $gasto = Gasto::factory()->create();
    $adjunto = Adjunto::factory()->create(['entidad_id' => $gasto->id]);

    adjuntosDeGasto($gasto, Usuario::factory()->admin()->create())
        ->assertSeeHtml('wire:click="pedirBorrar('.$adjunto->id.')"');
});

it('RF-84: sin adjuntos dice «Aún no hay adjuntos»', function () {
    adjuntosDeGasto(Gasto::factory()->create())->assertSee('Aún no hay adjuntos');
});
