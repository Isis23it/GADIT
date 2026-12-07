<div class="mx-auto max-w-2xl">
    <p class="mb-4 text-sm text-gray-600">Los campos con <span class="text-red-600" aria-hidden="true">*</span><span class="sr-only">asterisco</span> son obligatorios.</p>

    <x-formulario id="f-gasto" wire:submit="guardar" :error-regla="$errorRegla">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <x-etiqueta para="importe" obligatorio>Importe con IVA</x-etiqueta>
                <div class="mt-1 flex min-h-11 items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-3 shadow-sm focus-within:border-blue-700 focus-within:ring-2 focus-within:ring-blue-700">
                    <span class="text-gray-600" aria-hidden="true">$</span>
                    <input id="importe" type="text" inputmode="decimal" wire:model="importe" placeholder="0.00" autocomplete="off" aria-required="true" autofocus
                           @error('importe') aria-invalid="true" aria-describedby="importe-error" @enderror
                           class="min-w-0 flex-1 border-0 bg-transparent p-0 text-right text-base focus:ring-0 sm:text-sm">
                </div>
                <x-error-campo para="importe" />
            </div>
            <div>
                <x-etiqueta para="fecha" obligatorio>Fecha</x-etiqueta>
                <input id="fecha" type="date" wire:model="fecha" aria-required="true"
                       @error('fecha') aria-invalid="true" aria-describedby="fecha-error" @enderror
                       class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                <x-error-campo para="fecha" />
            </div>
        </div>

        <div>
            <x-etiqueta para="concepto" obligatorio>Concepto</x-etiqueta>
            <input id="concepto" type="text" wire:model="concepto" maxlength="200" autocomplete="off" aria-required="true"
                   @error('concepto') aria-invalid="true" aria-describedby="concepto-error" @enderror
                   class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
            <x-error-campo para="concepto" />
        </div>

        <div>
            <x-etiqueta para="categoriaId" obligatorio>Categoría</x-etiqueta>
            <select id="categoriaId" wire:model.live="categoriaId" aria-required="true"
                    @error('categoriaId') aria-invalid="true" aria-describedby="categoriaId-error" @enderror
                    class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                <option value="">Elige una categoría</option>
                @foreach ($categoriasPorGrupo as $grupo => $categorias)
                    <optgroup label="{{ $grupo }}">
                        @foreach ($categorias as $categoria)
                            <option value="{{ $categoria->id }}">{{ $categoria->nombre }}</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
            <x-error-campo para="categoriaId" />
        </div>

        <div>
            <x-etiqueta para="cuentaId" obligatorio>Cuenta</x-etiqueta>
            <select id="cuentaId" wire:model="cuentaId" aria-required="true"
                    @unless ($editando)
                        x-data
                        x-init="try { const c = localStorage.getItem('gadit.gasto.cuenta'); if (c && ! $wire.cuentaId && [...$el.options].some(o => o.value === c)) $wire.cuentaId = c } catch (e) {}"
                        x-on:change="try { localStorage.setItem('gadit.gasto.cuenta', $el.value) } catch (e) {}"
                    @endunless
                    @error('cuentaId') aria-invalid="true" aria-describedby="cuentaId-error" @enderror
                    class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                <option value="">Elige la cuenta</option>
                @foreach ($cuentas as $cuenta)
                    <option value="{{ $cuenta->id }}">{{ $cuenta->nombre }}</option>
                @endforeach
            </select>
            <x-error-campo para="cuentaId" />
        </div>

        <div>
            <x-etiqueta para="proyectoId" :obligatorio="false">Proyecto</x-etiqueta>
            <select id="proyectoId" wire:model.live="proyectoId"
                    @error('proyectoId') aria-invalid="true" aria-describedby="proyectoId-error" @enderror
                    class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                <option value="">Sin proyecto</option>
                @foreach ($proyectos as $proyecto)
                    <option value="{{ $proyecto->id }}">{{ $proyecto->nombre }}</option>
                @endforeach
            </select>
            <x-error-campo para="proyectoId" />
            @if ($avisoSinProyecto)
                <p class="mt-1 text-sm text-amber-800" role="status">Este gasto no tiene proyecto. Se guarda igual y queda pendiente de asignar.</p>
            @endif
        </div>

        @if ($pideBeneficiario)
            <div>
                <x-etiqueta para="beneficiarioId" :obligatorio="true">Beneficiario</x-etiqueta>
                <select id="beneficiarioId" wire:model="beneficiarioId" aria-required="true"
                        @error('beneficiarioId') aria-invalid="true" aria-describedby="beneficiarioId-error" @enderror
                        class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                    <option value="">Elige a la persona</option>
                    @foreach ($personas as $persona)
                        <option value="{{ $persona->id }}">{{ $persona->nombre }}</option>
                    @endforeach
                </select>
                <x-error-campo para="beneficiarioId" />
            </div>
        @endif

        @if ($pidePeriodo)
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <x-etiqueta para="periodoInicio" :obligatorio="false">Inicio del periodo</x-etiqueta>
                    <input id="periodoInicio" type="date" wire:model="periodoInicio"
                           @error('periodoInicio') aria-invalid="true" aria-describedby="periodoInicio-error" @enderror
                           class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                    <x-error-campo para="periodoInicio" />
                </div>
                <div>
                    <x-etiqueta para="periodoFin" :obligatorio="false">Fin del periodo</x-etiqueta>
                    <input id="periodoFin" type="date" wire:model="periodoFin"
                           @error('periodoFin') aria-invalid="true" aria-describedby="periodoFin-error" @enderror
                           class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                    <x-error-campo para="periodoFin" />
                </div>
            </div>
        @endif

        <div>
            <x-etiqueta para="observaciones" :obligatorio="false">Observaciones</x-etiqueta>
            <textarea id="observaciones" wire:model="observaciones" rows="2" maxlength="255"
                      class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm"></textarea>
            <x-error-campo para="observaciones" />
        </div>

        <details @if ($errors->hasAny(['ivaIncluido', 'cfdiUuid'])) open @endif class="rounded-lg border border-gray-200 bg-white px-3 py-2">
            <summary class="min-h-11 cursor-pointer py-2 text-sm font-medium text-gray-700">Más datos <span class="font-normal text-gray-600">(IVA incluido, UUID del CFDI, estatus)</span></summary>
            <div class="space-y-4 pb-3">
                <div>
                    <x-etiqueta para="ivaIncluido" :obligatorio="false">IVA incluido</x-etiqueta>
                    <input id="ivaIncluido" type="text" inputmode="decimal" wire:model="ivaIncluido" autocomplete="off"
                           @error('ivaIncluido') aria-invalid="true" aria-describedby="ivaIncluido-error" @enderror
                           class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                    <x-error-campo para="ivaIncluido" />
                </div>
                <div>
                    <x-etiqueta para="cfdiUuid" :obligatorio="false">UUID del CFDI</x-etiqueta>
                    <input id="cfdiUuid" type="text" wire:model="cfdiUuid" maxlength="36" autocomplete="off"
                           @error('cfdiUuid') aria-invalid="true" aria-describedby="cfdiUuid-error" @enderror
                           class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                    <x-error-campo para="cfdiUuid" />
                </div>
                <div>
                    <x-etiqueta para="estatusRevision" :obligatorio="false">Estatus de revisión</x-etiqueta>
                    <select id="estatusRevision" wire:model="estatusRevision"
                            class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                        @foreach ($estatusOpciones as $opcion)
                            <option value="{{ $opcion->value }}">{{ $opcion->label() }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </details>

        @if ($duplicadoId)
            <div role="alert" class="rounded-md border border-amber-800/30 bg-amber-100 px-4 py-3 text-sm text-amber-900">
                Parece duplicado del gasto <a href="{{ route('gastos.editar', $duplicadoId) }}" class="font-medium underline">#{{ $duplicadoId }}</a>. ¿Guardar de todos modos?
                <div class="mt-2 flex gap-2">
                    <button type="button" wire:click="guardarDeTodosModos" class="min-h-11 rounded-md bg-blue-700 px-4 py-2 text-sm font-medium text-white hover:bg-blue-800">Guardar de todos modos</button>
                    <button type="button" wire:click="descartarDuplicado" class="min-h-11 rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-900 hover:bg-gray-50">Revisar</button>
                </div>
            </div>
        @endif

        <div class="flex flex-col gap-2 sm:flex-row">
            <x-formulario.pie :otro="! $editando" />
        </div>
    </x-formulario>

    <section class="mt-6" aria-labelledby="titulo-comprobante">
        <h2 id="titulo-comprobante" class="text-sm font-medium text-gray-700">Comprobante</h2>
        @if ($editando)
            <livewire:adjuntos.adjuntos entidad="gasto" :registro-id="$gastoId" :key="'adjuntos-'.$gastoId" />
        @else
            <p class="mt-1 text-sm text-gray-600">El comprobante se agrega al guardar el gasto.</p>
        @endif
    </section>
</div>
