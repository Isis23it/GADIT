<section aria-labelledby="adjuntos-titulo" class="space-y-4">
    <h2 id="adjuntos-titulo" class="text-lg font-semibold text-gray-900">Adjuntos</h2>

    @if ($puedeSubir)
        <div
            x-data="{ arrastrando: false, subiendo: false }"
            x-on:livewire-upload-start="subiendo = true"
            x-on:livewire-upload-finish="subiendo = false"
            x-on:livewire-upload-error="subiendo = false"
            x-on:dragover.prevent="arrastrando = true"
            x-on:dragleave.prevent="arrastrando = false"
            x-on:drop.prevent="arrastrando = false; $refs.archivos.files = $event.dataTransfer.files; $refs.archivos.dispatchEvent(new Event('change', { bubbles: true }))"
            x-bind:class="arrastrando ? 'border-blue-700 bg-blue-50' : 'border-gray-300'"
            class="rounded-md border-2 border-dashed p-4 text-sm text-gray-900"
        >
            <p>Arrastra archivos aquí o elígelos. PDF, XML, JPG, JPEG o PNG, hasta 10 MB cada uno y 10 por registro.</p>

            <div class="mt-3 flex flex-wrap gap-2">
                <label for="adjuntos-archivos" class="inline-flex min-h-11 cursor-pointer items-center rounded-md border border-gray-300 bg-white px-4 py-2 font-medium text-gray-900 hover:bg-gray-50">Elegir archivos</label>
                <label for="adjuntos-foto" class="inline-flex min-h-11 cursor-pointer items-center rounded-md border border-gray-300 bg-white px-4 py-2 font-medium text-gray-900 hover:bg-gray-50">Tomar foto</label>
            </div>

            <input id="adjuntos-archivos" x-ref="archivos" type="file" wire:model="archivos" multiple accept=".pdf,.xml,.jpg,.jpeg,.png" class="sr-only">
            <input id="adjuntos-foto" type="file" wire:model="archivos" accept="image/*" capture="environment" class="sr-only">

            <p x-show="subiendo" x-cloak role="status" class="mt-2 text-gray-600">Subiendo…</p>
            <x-error-campo para="archivos" />
        </div>
    @endif

    @if ($adjuntos->isEmpty())
        <p class="text-sm text-gray-600">Aún no hay adjuntos</p>
    @else
        <ul class="divide-y divide-gray-200 rounded-md border border-gray-300">
            @foreach ($adjuntos as $adjunto)
                <li class="flex items-center justify-between gap-3 px-4 py-1 text-sm">
                    <div class="min-w-0">
                        <a href="{{ route('adjuntos.descargar', $adjunto) }}" target="_blank" rel="noopener" class="flex min-h-11 items-center truncate font-medium text-blue-700 underline">{{ $adjunto->nombre }}</a>
                        <span class="block text-xs text-gray-600">{{ $adjunto->created_at?->timezone('America/Mexico_City')->format('d/m/Y') }}</span>
                    </div>

                    @can('delete', $adjunto)
                        <button type="button" wire:click="pedirBorrar({{ $adjunto->id }})" aria-label="Eliminar {{ $adjunto->nombre }}" class="flex min-h-11 min-w-11 items-center justify-center rounded-md px-2 font-medium text-red-700 hover:text-red-800">Eliminar</button>
                    @endcan
                </li>
            @endforeach
        </ul>
    @endif

    <x-confirmar-borrado nombre="borrar-adjunto" registro="adjunto" wire:click="eliminar">{{ $borrarNombre }}</x-confirmar-borrado>
</section>
