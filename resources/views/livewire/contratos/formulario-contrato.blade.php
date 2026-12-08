<div class="mx-auto max-w-3xl">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-xl font-semibold text-gray-900">{{ $titulo }}</h1>
        @if ($contrato)
            <a href="{{ route('contratos.ver', $contrato->id) }}" class="inline-flex min-h-11 items-center justify-center rounded-md border border-gray-300 bg-white px-4 text-sm font-medium text-gray-900 hover:bg-gray-50">Ver contrato</a>
        @elseif ($padre)
            <a href="{{ route('contratos.ver', $padre->id) }}" class="inline-flex min-h-11 items-center justify-center rounded-md border border-gray-300 bg-white px-4 text-sm font-medium text-gray-900 hover:bg-gray-50">Volver al contrato</a>
        @else
            <a href="{{ route('contratos') }}" class="inline-flex min-h-11 items-center justify-center rounded-md border border-gray-300 bg-white px-4 text-sm font-medium text-gray-900 hover:bg-gray-50">Volver a contratos</a>
        @endif
    </div>

    <p class="mb-4 text-sm text-gray-600">Los campos con <span class="text-red-600" aria-hidden="true">*</span><span class="sr-only">asterisco</span> son obligatorios. Los importes son sin IVA.</p>

    <x-formulario id="f-contrato" wire:submit="guardar" :error-regla="$errorRegla">
        <div>
            <x-etiqueta para="proyectoId" obligatorio>Proyecto</x-etiqueta>
            <select id="proyectoId" wire:model="proyectoId" aria-required="true" @disabled($proyectoFijo)
                    @error('proyectoId') aria-invalid="true" aria-describedby="proyectoId-error" @enderror
                    class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                <option value="">Elige un proyecto</option>
                @foreach ($proyectos as $id => $nombre)
                    <option value="{{ $id }}">{{ $nombre }}</option>
                @endforeach
            </select>
            <x-error-campo para="proyectoId" />
            @if ($proyectoFijo)
                <p class="mt-1 text-sm text-gray-600">El proyecto no se puede cambiar una vez creado el contrato.</p>
            @endif
        </div>

        <div>
            <x-etiqueta para="concepto" obligatorio>Concepto</x-etiqueta>
            <input id="concepto" type="text" wire:model="concepto" maxlength="200" autocomplete="off" aria-required="true"
                   @error('concepto') aria-invalid="true" aria-describedby="concepto-error" @enderror
                   class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
            <x-error-campo para="concepto" />
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <x-etiqueta para="numeroPedido" :obligatorio="false">Número de pedido</x-etiqueta>
                <input id="numeroPedido" type="text" wire:model="numeroPedido" maxlength="60" autocomplete="off"
                       @error('numeroPedido') aria-invalid="true" aria-describedby="numeroPedido-error" @enderror
                       class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                <x-error-campo para="numeroPedido" />
            </div>
            <div>
                <x-etiqueta para="fecha" :obligatorio="false">Fecha</x-etiqueta>
                <input id="fecha" type="date" wire:model="fecha"
                       @error('fecha') aria-invalid="true" aria-describedby="fecha-error" @enderror
                       class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                <x-error-campo para="fecha" />
            </div>
            <div>
                <x-etiqueta para="importe" obligatorio>Importe (sin IVA)</x-etiqueta>
                <input id="importe" type="text" inputmode="decimal" wire:model="importe" autocomplete="off" aria-required="true"
                       @error('importe') aria-invalid="true" aria-describedby="importe-error" @enderror
                       class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base tabular-nums shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                <x-error-campo para="importe" />
            </div>
            <div>
                <x-etiqueta para="ivaPct" obligatorio>IVA (%)</x-etiqueta>
                <input id="ivaPct" type="text" inputmode="decimal" wire:model="ivaPct" autocomplete="off" aria-required="true"
                       @error('ivaPct') aria-invalid="true" aria-describedby="ivaPct-error" @enderror
                       class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base tabular-nums shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                <x-error-campo para="ivaPct" />
            </div>
        </div>

        @if ($modo === 'editar')
            <div>
                <x-etiqueta para="estatus" obligatorio>Estatus</x-etiqueta>
                <select id="estatus" wire:model="estatus" aria-required="true"
                        @error('estatus') aria-invalid="true" aria-describedby="estatus-error" @enderror
                        class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                    @foreach ($estatuses as $e)
                        <option value="{{ $e->value }}">{{ $e->label() }}</option>
                    @endforeach
                </select>
                <x-error-campo para="estatus" />
            </div>
        @endif

        <div>
            <x-etiqueta para="notas" :obligatorio="false">Notas</x-etiqueta>
            <textarea id="notas" rows="2" wire:model="notas" maxlength="255"
                      @error('notas') aria-invalid="true" aria-describedby="notas-error" @enderror
                      class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm"></textarea>
            <x-error-campo para="notas" />
        </div>

        <div class="flex flex-col gap-2 sm:flex-row">
            <x-formulario.pie />
        </div>
    </x-formulario>
</div>
