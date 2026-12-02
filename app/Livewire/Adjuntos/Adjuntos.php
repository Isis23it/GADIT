<?php

namespace App\Livewire\Adjuntos;

use App\Enums\EntidadAdjunto;
use App\Models\Adjunto;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Adjuntos de un registro (RF-34, RF-08): arrastrar o elegir varios archivos, «Tomar foto» en el celular,
 * lista con enlace al visor y borrado solo para admin. Se usa igual en gasto, factura, cobro y contrato:
 * <livewire:adjuntos.adjuntos entidad="gasto" :registro-id="$gasto->id" />
 *
 * Sube quien puede editar el registro padre (Policy update); ver y descargar lo decide el controlador (SEG-08).
 */
class Adjuntos extends Component
{
    use WithFileUploads;

    #[Locked]
    public string $entidad = '';

    #[Locked]
    public int $registroId = 0;

    /** @var array<int, UploadedFile> Archivos recién elegidos; se procesan y se vacían. */
    public array $archivos = [];

    /** Adjunto que se está confirmando para borrar; lo fija el servidor, nunca el cliente. */
    #[Locked]
    public ?int $borrarId = null;

    #[Locked]
    public ?string $borrarNombre = null;

    public function mount(string $entidad, int $registroId): void
    {
        $this->entidad = $entidad;
        $this->registroId = $registroId;

        Gate::authorize('view', $this->padre());
    }

    /** Al terminar la subida temporal, valida y guarda. */
    public function updatedArchivos(): void
    {
        $this->subir();
    }

    public function subir(): void
    {
        Gate::authorize('update', $this->padre());

        $this->resetErrorBag();

        if ($this->archivos === []) {
            return;
        }

        $validador = Validator::make(['archivos' => $this->archivos], [
            'archivos' => ['array'],
            'archivos.*' => ['file', 'mimes:'.implode(',', config('gadit.adjuntos.mimes')), 'max:'.config('gadit.adjuntos.max_kb')],
        ], [
            'archivos.*.mimes' => 'Solo se admiten archivos PDF, XML, JPG, JPEG o PNG.',
            'archivos.*.max' => 'Cada archivo puede pesar hasta '.intdiv((int) config('gadit.adjuntos.max_kb'), 1024).' MB.',
            'archivos.*.file' => 'No se pudo subir el archivo.',
        ]);

        if ($validador->fails()) {
            $this->reset('archivos');
            $this->addError('archivos', (string) $validador->errors()->first());

            return;
        }

        $maximo = (int) config('gadit.adjuntos.max_por_registro');

        if ($this->adjuntosDelRegistro()->count() + count($this->archivos) > $maximo) {
            $this->reset('archivos');
            $this->addError('archivos', "Un registro admite hasta {$maximo} adjuntos.");

            return;
        }

        foreach ($this->archivos as $archivo) {
            $this->guardar($archivo);
        }

        $this->reset('archivos');
        $this->dispatch('aviso', tipo: 'exito', mensaje: 'Guardado');
    }

    /** Abre la confirmación de borrado de un adjunto de este registro (solo admin). */
    public function pedirBorrar(int $id): void
    {
        $adjunto = $this->adjuntosDelRegistro()->findOrFail($id);

        Gate::authorize('delete', $adjunto);

        $this->borrarId = $adjunto->id;
        $this->borrarNombre = $adjunto->nombre;

        $this->dispatch('abrir-modal', nombre: 'borrar-adjunto');
    }

    public function eliminar(): void
    {
        abort_if($this->borrarId === null, 404);

        $adjunto = $this->adjuntosDelRegistro()->findOrFail($this->borrarId);

        Gate::authorize('delete', $adjunto);

        // El modelo borra el archivo del disco al eliminarse y Auditable deja la fila de bitácora.
        $adjunto->delete();

        $this->borrarId = null;
        $this->borrarNombre = null;

        $this->dispatch('aviso', tipo: 'exito', mensaje: 'Eliminado');
        $this->dispatch('cerrar-modal', nombre: 'borrar-adjunto');
    }

    public function render(): View
    {
        return view('livewire.adjuntos.adjuntos', [
            'adjuntos' => $this->adjuntosDelRegistro()->orderBy('created_at')->orderBy('id')->get(),
            'puedeSubir' => Gate::allows('update', $this->padre()),
        ]);
    }

    private function guardar(UploadedFile $archivo): void
    {
        // La extensión sale del contenido (SEG-08), no del nombre que manda el navegador.
        $extension = strtolower((string) $archivo->guessExtension());
        $ruta = Storage::disk('local')->putFileAs(
            "adjuntos/{$this->entidad}/{$this->registroId}",
            $archivo,
            Str::uuid().'.'.$extension,
        );

        try {
            Adjunto::create([
                'entidad' => $this->entidad,
                'entidad_id' => $this->registroId,
                'nombre' => $this->nombreDepurado($archivo, $extension),
                'ruta' => $ruta,
                'mime' => $archivo->getMimeType(),
                'subido_por' => Auth::id(),
            ]);
        } catch (\Throwable $e) {
            Storage::disk('local')->delete((string) $ruta);

            throw $e;
        }
    }

    /** Nombre original sin rutas ni caracteres raros y con la extensión real. */
    private function nombreDepurado(UploadedFile $archivo, string $extension): string
    {
        $base = pathinfo(basename($archivo->getClientOriginalName()), PATHINFO_FILENAME);
        $base = trim((string) preg_replace('/[^\pL\pN ._()\-]+/u', '', $base));

        return Str::limit($base === '' ? 'archivo' : $base, 170, '').'.'.$extension;
    }

    /** @return Builder<Adjunto> */
    private function adjuntosDelRegistro(): Builder
    {
        return Adjunto::query()->where('entidad', $this->entidad)->where('entidad_id', $this->registroId);
    }

    private function padre(): Model
    {
        $clase = EntidadAdjunto::tryFrom($this->entidad) === null ? null : Relation::getMorphedModel($this->entidad);

        abort_if($clase === null, 404);

        return $clase::query()->findOrFail($this->registroId);
    }
}
