<div>
    @can('create', \App\Models\Persona::class)
        <div class="mb-3 flex justify-end">
            <x-boton-accion wire:click="abrir">Nueva persona</x-boton-accion>
        </div>
    @endcan

    <x-listado.barra etiqueta="Buscar personas" :tamanos="$this->tamanosPagina()"
                     :ordenes="['nombre' => 'Nombre', 'alias' => 'Alias', 'telefono' => 'Teléfono', 'socio' => 'Socio', 'estado' => 'Estado']"
                     :orden-activo="$ordenActivo" :direccion="$direccion">
        <div>
            <label for="filtro-estado" class="block text-sm font-medium text-gray-700">Estado</label>
            <select id="filtro-estado" wire:model.live="filtros.estado"
                    class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                <option value="">Todos</option>
                <option value="activo">Activo</option>
                <option value="inactivo">Inactivo</option>
            </select>
        </div>
        <div>
            <label for="filtro-socio" class="block text-sm font-medium text-gray-700">Socio</label>
            <select id="filtro-socio" wire:model.live="filtros.socio"
                    class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                <option value="">Todos</option>
                <option value="si">Sí</option>
                <option value="no">No</option>
            </select>
        </div>
    </x-listado.barra>

    <x-listado.fichas :fichas="$fichas" />

    <x-listado.resumen :total="$personas->total()" class="mt-3" />

    @if ($personas->total() === 0)
        <x-listado.vacio plural="personas" :filtrado="$hayFiltros" />
    @else
        {{-- Escritorio y tableta: tabla (RF-81) --}}
        <div class="mt-3 hidden overflow-x-auto rounded-lg border border-gray-200 bg-white md:block lg:overflow-visible">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <caption class="sr-only">Lista de personas</caption>
                <thead class="bg-gray-50 text-left text-gray-600 lg:sticky lg:top-0">
                    <tr>
                        <x-listado.encabezado columna="nombre" :orden="$ordenActivo" :direccion="$direccion">Nombre</x-listado.encabezado>
                        <x-listado.encabezado columna="alias" :orden="$ordenActivo" :direccion="$direccion">Alias</x-listado.encabezado>
                        <x-listado.encabezado columna="telefono" :orden="$ordenActivo" :direccion="$direccion">Teléfono</x-listado.encabezado>
                        <x-listado.encabezado columna="socio" :orden="$ordenActivo" :direccion="$direccion">Socio</x-listado.encabezado>
                        <x-listado.encabezado columna="estado" :orden="$ordenActivo" :direccion="$direccion">Estado</x-listado.encabezado>
                        <th scope="col" class="px-4 py-3"><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @foreach ($personas as $persona)
                        <tr wire:key="fila-{{ $persona->id }}">
                            <td class="px-4 py-3 font-medium text-gray-900">{{ $persona->nombre }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $persona->alias ?? '—' }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $persona->telefono ?? '—' }}</td>
                            <td class="px-4 py-3">
                                @if ($persona->es_socio)
                                    <x-insignia color="azul">Socio</x-insignia>
                                @else
                                    <span class="text-gray-700">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <x-insignia :color="$persona->activo ? 'verde' : 'gris'">{{ $persona->activo ? 'Activo' : 'Inactivo' }}</x-insignia>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end gap-2">
                                    @can('update', $persona)
                                        <button type="button" wire:click="abrir({{ $persona->id }})"
                                                class="min-h-11 rounded-md border border-gray-300 bg-white px-3 text-sm font-medium text-gray-900 hover:bg-gray-50">Editar</button>
                                    @endcan
                                    @can('delete', $persona)
                                        <button type="button" wire:click="alternarActivo({{ $persona->id }})"
                                                class="min-h-11 rounded-md border border-gray-300 bg-white px-3 text-sm font-medium text-gray-900 hover:bg-gray-50">{{ $persona->activo ? 'Desactivar' : 'Reactivar' }}</button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Móvil: tarjetas con el nombre como título (RF-81) --}}
        <ul class="mt-3 space-y-3 md:hidden" aria-label="Personas">
            @foreach ($personas as $persona)
                <li wire:key="tarjeta-{{ $persona->id }}" class="rounded-xl border border-gray-200 bg-white px-4 py-3">
                    <p class="font-semibold text-gray-900">{{ $persona->nombre }}</p>
                    <p class="text-sm text-gray-700">{{ $persona->alias ?? 'Sin alias' }}</p>
                    <p class="text-sm text-gray-700">{{ $persona->telefono ?? 'Sin teléfono' }}</p>
                    <div class="mt-2 flex flex-wrap items-center gap-2 text-sm text-gray-700">
                        @if ($persona->es_socio)
                            <x-insignia color="azul">Socio</x-insignia>
                        @endif
                        <x-insignia :color="$persona->activo ? 'verde' : 'gris'">{{ $persona->activo ? 'Activo' : 'Inactivo' }}</x-insignia>
                    </div>
                    <div class="mt-3 flex gap-2">
                        @can('update', $persona)
                            <button type="button" wire:click="abrir({{ $persona->id }})"
                                    class="min-h-11 flex-1 rounded-md border border-gray-300 bg-white px-3 text-sm font-medium text-gray-900 hover:bg-gray-50">Editar</button>
                        @endcan
                        @can('delete', $persona)
                            <button type="button" wire:click="alternarActivo({{ $persona->id }})"
                                    class="min-h-11 flex-1 rounded-md border border-gray-300 bg-white px-3 text-sm font-medium text-gray-900 hover:bg-gray-50">{{ $persona->activo ? 'Desactivar' : 'Reactivar' }}</button>
                        @endcan
                    </div>
                </li>
            @endforeach
        </ul>

        <x-listado.paginacion :paginador="$personas" />
    @endif

    @if (auth()->user()->can('create', \App\Models\Persona::class) || auth()->user()->can('update', new \App\Models\Persona))
        <x-modal nombre="persona" :titulo="$personaId ? 'Editar persona' : 'Nueva persona'" :descartar="true">
            <x-formulario id="f-persona" wire:submit="guardar" :error-regla="$errorRegla">
                <div>
                    <x-etiqueta para="nombre" obligatorio>Nombre</x-etiqueta>
                    <input id="nombre" type="text" wire:model="nombre" maxlength="120" autocomplete="off" aria-required="true"
                           @error('nombre') aria-invalid="true" aria-describedby="nombre-error" @enderror
                           class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                    <x-error-campo para="nombre" />
                </div>
                <div>
                    <x-etiqueta para="alias" :obligatorio="false">Alias</x-etiqueta>
                    <input id="alias" type="text" wire:model="alias" maxlength="60" autocomplete="off"
                           @error('alias') aria-invalid="true" aria-describedby="alias-error" @enderror
                           class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                    <x-error-campo para="alias" />
                </div>
                <div>
                    <x-etiqueta para="telefono" :obligatorio="false">Teléfono</x-etiqueta>
                    <input id="telefono" type="tel" wire:model="telefono" maxlength="30" autocomplete="off"
                           @error('telefono') aria-invalid="true" aria-describedby="telefono-error" @enderror
                           class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                    <x-error-campo para="telefono" />
                </div>
                <div>
                    <x-etiqueta para="notas" :obligatorio="false">Notas</x-etiqueta>
                    <input id="notas" type="text" wire:model="notas" maxlength="255" autocomplete="off"
                           @error('notas') aria-invalid="true" aria-describedby="notas-error" @enderror
                           class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                    <x-error-campo para="notas" />
                </div>
                <div class="flex items-center gap-2 pt-1">
                    <input id="es-socio" type="checkbox" wire:model="esSocio" class="h-5 w-5 rounded border-gray-300 text-blue-700 focus:ring-blue-700">
                    <label for="es-socio" class="text-sm font-medium text-gray-700">Es socio</label>
                </div>
                <div>
                    <div class="flex items-center gap-2 pt-1">
                        <input id="activo" type="checkbox" wire:model="activo"
                               @error('activo') aria-invalid="true" aria-describedby="activo-error" @enderror
                               class="h-5 w-5 rounded border-gray-300 text-blue-700 focus:ring-blue-700">
                        <label for="activo" class="text-sm font-medium text-gray-700">Activo</label>
                    </div>
                    <x-error-campo para="activo" />
                </div>
            </x-formulario>

            <x-slot:pie>
                <button type="button" x-on:click="cerrar()"
                        class="min-h-11 rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-900 hover:bg-gray-50">Cancelar</button>
                <x-formulario.pie formulario="f-persona" :otro="! $personaId" />
            </x-slot:pie>
        </x-modal>
    @endif
</div>
