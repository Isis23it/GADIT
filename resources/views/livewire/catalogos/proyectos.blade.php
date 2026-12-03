<div>
    @can('create', \App\Models\Proyecto::class)
        <div class="mb-3 flex justify-end">
            <x-boton-accion wire:click="abrir">Nuevo proyecto</x-boton-accion>
        </div>
    @endcan

    <x-listado.barra etiqueta="Buscar proyectos" :tamanos="$this->tamanosPagina()"
                     :ordenes="['codigo' => 'Código', 'nombre' => 'Nombre', 'estatus' => 'Estatus', 'inicio' => 'Inicio', 'fin' => 'Fin']"
                     :orden-activo="$ordenActivo" :direccion="$direccion">
        <div>
            <label for="filtro-estatus" class="block text-sm font-medium text-gray-700">Estatus</label>
            <select id="filtro-estatus" wire:model.live="filtros.estatus"
                    class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                <option value="">Todos</option>
                @foreach ($estatusOpciones as $opcion)
                    <option value="{{ $opcion->value }}">{{ $opcion->label() }}</option>
                @endforeach
            </select>
        </div>
    </x-listado.barra>

    <x-listado.fichas :fichas="$fichas" />

    <x-listado.resumen :total="$proyectos->total()" class="mt-3" />

    @if ($proyectos->total() === 0)
        <x-listado.vacio plural="proyectos" :filtrado="$hayFiltros" />
    @else
        {{-- Escritorio y tableta: tabla (RF-81) --}}
        <div class="mt-3 hidden overflow-x-auto rounded-lg border border-gray-200 bg-white md:block lg:overflow-visible">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <caption class="sr-only">Lista de proyectos</caption>
                <thead class="bg-gray-50 text-left text-gray-600 lg:sticky lg:top-0">
                    <tr>
                        <x-listado.encabezado columna="codigo" :orden="$ordenActivo" :direccion="$direccion">Código</x-listado.encabezado>
                        <x-listado.encabezado columna="nombre" :orden="$ordenActivo" :direccion="$direccion">Nombre</x-listado.encabezado>
                        <th scope="col" class="px-4 py-3 font-medium">Cliente</th>
                        <x-listado.encabezado columna="estatus" :orden="$ordenActivo" :direccion="$direccion">Estatus</x-listado.encabezado>
                        <x-listado.encabezado columna="inicio" :orden="$ordenActivo" :direccion="$direccion">Inicio</x-listado.encabezado>
                        <x-listado.encabezado columna="fin" :orden="$ordenActivo" :direccion="$direccion">Fin</x-listado.encabezado>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Contratado <span class="font-normal text-gray-500">(sin IVA)</span></th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Gastado <span class="font-normal text-gray-500">(con IVA)</span></th>
                        <th scope="col" class="px-4 py-3"><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @foreach ($proyectos as $proyecto)
                        <tr wire:key="fila-{{ $proyecto->id }}">
                            <td class="px-4 py-3 text-gray-700">{{ $proyecto->codigo ?? '—' }}</td>
                            <td class="px-4 py-3 font-medium text-gray-900">{{ $proyecto->nombre }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $proyecto->cliente->nombre }}</td>
                            <td class="px-4 py-3">
                                <x-insignia :color="match ($proyecto->estatus->value) { 'terminado' => 'verde', 'suspendido' => 'ambar', default => 'azul' }">{{ $proyecto->estatus->label() }}</x-insignia>
                            </td>
                            <td class="px-4 py-3 text-gray-700">{{ \App\Support\Formato::fecha($proyecto->fecha_inicio) ?: '—' }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ \App\Support\Formato::fecha($proyecto->fecha_fin) ?: '—' }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-gray-700">{{ \App\Support\Formato::moneda($proyecto->contratado ?? '0.00') }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-gray-700">{{ \App\Support\Formato::moneda($proyecto->gastado ?? '0.00') }}</td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end gap-2">
                                    @can('update', $proyecto)
                                        <button type="button" wire:click="abrir({{ $proyecto->id }})"
                                                class="min-h-11 rounded-md border border-gray-300 bg-white px-3 text-sm font-medium text-gray-900 hover:bg-gray-50">Editar</button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Móvil: tarjetas con el nombre como título (RF-81) --}}
        <ul class="mt-3 space-y-3 md:hidden" aria-label="Proyectos">
            @foreach ($proyectos as $proyecto)
                <li wire:key="tarjeta-{{ $proyecto->id }}" class="rounded-xl border border-gray-200 bg-white px-4 py-3">
                    <p class="font-semibold text-gray-900">{{ $proyecto->nombre }}</p>
                    <p class="text-sm text-gray-700">{{ $proyecto->codigo ?? 'Sin código' }} · {{ $proyecto->cliente->nombre }}</p>
                    <p class="text-sm text-gray-700">{{ \App\Support\Formato::fecha($proyecto->fecha_inicio) ?: 'Sin inicio' }} – {{ \App\Support\Formato::fecha($proyecto->fecha_fin) ?: 'Sin fin' }}</p>
                    <p class="text-sm text-gray-700">Contratado {{ \App\Support\Formato::moneda($proyecto->contratado ?? '0.00') }} sin IVA · Gastado {{ \App\Support\Formato::moneda($proyecto->gastado ?? '0.00') }} con IVA</p>
                    <div class="mt-2 flex flex-wrap items-center gap-2 text-sm text-gray-700">
                        <x-insignia :color="match ($proyecto->estatus->value) { 'terminado' => 'verde', 'suspendido' => 'ambar', default => 'azul' }">{{ $proyecto->estatus->label() }}</x-insignia>
                    </div>
                    <div class="mt-3 flex gap-2">
                        @can('update', $proyecto)
                            <button type="button" wire:click="abrir({{ $proyecto->id }})"
                                    class="min-h-11 flex-1 rounded-md border border-gray-300 bg-white px-3 text-sm font-medium text-gray-900 hover:bg-gray-50">Editar</button>
                        @endcan
                    </div>
                </li>
            @endforeach
        </ul>

        <x-listado.paginacion :paginador="$proyectos" />
    @endif

    @if (auth()->user()->can('create', \App\Models\Proyecto::class) || auth()->user()->can('update', new \App\Models\Proyecto))
        <x-modal nombre="proyecto" :titulo="$proyectoId ? 'Editar proyecto' : 'Nuevo proyecto'" :descartar="true">
            <x-formulario id="f-proyecto" wire:submit="guardar" :error-regla="$errorRegla">
                <div>
                    <x-etiqueta para="clienteId" obligatorio>Cliente</x-etiqueta>
                    <select id="clienteId" wire:model="clienteId" aria-required="true"
                            @error('clienteId') aria-invalid="true" aria-describedby="clienteId-error" @enderror
                            class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                        <option value="">Elige un cliente</option>
                        @foreach ($clientesDisponibles as $cliente)
                            <option value="{{ $cliente->id }}">{{ $cliente->nombre }}</option>
                        @endforeach
                    </select>
                    <x-error-campo para="clienteId" />
                </div>
                <div>
                    <x-etiqueta para="codigo" :obligatorio="false">Código</x-etiqueta>
                    <input id="codigo" type="text" wire:model="codigo" maxlength="30" autocomplete="off"
                           @error('codigo') aria-invalid="true" aria-describedby="codigo-error" @enderror
                           class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                    <x-error-campo para="codigo" />
                </div>
                <div>
                    <x-etiqueta para="nombre" obligatorio>Nombre</x-etiqueta>
                    <input id="nombre" type="text" wire:model="nombre" maxlength="160" autocomplete="off" aria-required="true"
                           @error('nombre') aria-invalid="true" aria-describedby="nombre-error" @enderror
                           class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                    <x-error-campo para="nombre" />
                </div>
                <div>
                    <x-etiqueta para="ubicacion" :obligatorio="false">Ubicación</x-etiqueta>
                    <input id="ubicacion" type="text" wire:model="ubicacion" maxlength="160" autocomplete="off"
                           @error('ubicacion') aria-invalid="true" aria-describedby="ubicacion-error" @enderror
                           class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                    <x-error-campo para="ubicacion" />
                </div>
                <div>
                    <x-etiqueta para="estatus" obligatorio>Estatus</x-etiqueta>
                    <select id="estatus" wire:model="estatus" aria-required="true"
                            @error('estatus') aria-invalid="true" aria-describedby="estatus-error" @enderror
                            class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                        @foreach ($estatusOpciones as $opcion)
                            <option value="{{ $opcion->value }}">{{ $opcion->label() }}</option>
                        @endforeach
                    </select>
                    <x-error-campo para="estatus" />
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <x-etiqueta para="fechaInicio" :obligatorio="false">Fecha de inicio</x-etiqueta>
                        <input id="fechaInicio" type="date" wire:model="fechaInicio"
                               @error('fechaInicio') aria-invalid="true" aria-describedby="fechaInicio-error" @enderror
                               class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                        <x-error-campo para="fechaInicio" />
                    </div>
                    <div>
                        <x-etiqueta para="fechaFin" :obligatorio="false">Fecha de fin</x-etiqueta>
                        <input id="fechaFin" type="date" wire:model="fechaFin"
                               @error('fechaFin') aria-invalid="true" aria-describedby="fechaFin-error" @enderror
                               class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                        <x-error-campo para="fechaFin" />
                    </div>
                </div>
                <div>
                    <x-etiqueta para="notas" :obligatorio="false">Notas</x-etiqueta>
                    <input id="notas" type="text" wire:model="notas" maxlength="255" autocomplete="off"
                           @error('notas') aria-invalid="true" aria-describedby="notas-error" @enderror
                           class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                    <x-error-campo para="notas" />
                </div>
            </x-formulario>

            <x-slot:pie>
                <button type="button" x-on:click="cerrar()"
                        class="min-h-11 rounded border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-900 hover:bg-gray-50">Cancelar</button>
                <x-formulario.pie formulario="f-proyecto" :otro="! $proyectoId" />
            </x-slot:pie>
        </x-modal>
    @endif
</div>
