<div>
    @can('create', \App\Models\Cliente::class)
        <div class="mb-3 flex justify-end">
            <x-boton-accion wire:click="abrir">Nuevo cliente</x-boton-accion>
        </div>
    @endcan

    <x-listado.barra etiqueta="Buscar clientes" :tamanos="$this->tamanosPagina()"
                     :ordenes="['nombre' => 'Nombre', 'rfc' => 'RFC', 'contacto' => 'Contacto', 'estado' => 'Estado']"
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
    </x-listado.barra>

    <x-listado.fichas :fichas="$fichas" />

    <x-listado.resumen :total="$clientes->total()" class="mt-3" />

    @if ($clientes->total() === 0)
        <x-listado.vacio plural="clientes" :filtrado="$hayFiltros" />
    @else
        {{-- Escritorio y tableta: tabla (RF-81) --}}
        <div class="mt-3 hidden overflow-x-auto rounded-lg border border-gray-200 bg-white md:block lg:overflow-visible">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <caption class="sr-only">Lista de clientes</caption>
                <thead class="bg-gray-50 text-left text-gray-600 lg:sticky lg:top-0">
                    <tr>
                        <x-listado.encabezado columna="nombre" :orden="$ordenActivo" :direccion="$direccion">Nombre</x-listado.encabezado>
                        <x-listado.encabezado columna="rfc" :orden="$ordenActivo" :direccion="$direccion">RFC</x-listado.encabezado>
                        <x-listado.encabezado columna="contacto" :orden="$ordenActivo" :direccion="$direccion">Contacto</x-listado.encabezado>
                        <th scope="col" class="px-4 py-3 font-medium">Proyectos activos</th>
                        <x-listado.encabezado columna="estado" :orden="$ordenActivo" :direccion="$direccion">Estado</x-listado.encabezado>
                        <th scope="col" class="px-4 py-3"><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @foreach ($clientes as $cliente)
                        <tr wire:key="fila-{{ $cliente->id }}">
                            <td class="px-4 py-3 font-medium text-gray-900">{{ $cliente->nombre }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $cliente->rfc ?? '—' }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $cliente->contacto ?? '—' }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $cliente->proyectos_activos }}</td>
                            <td class="px-4 py-3">
                                <x-insignia :color="$cliente->activo ? 'verde' : 'gris'">{{ $cliente->activo ? 'Activo' : 'Inactivo' }}</x-insignia>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end gap-2">
                                    @can('update', $cliente)
                                        <button type="button" wire:click="abrir({{ $cliente->id }})"
                                                class="min-h-11 rounded-md border border-gray-300 bg-white px-3 text-sm font-medium text-gray-900 hover:bg-gray-50">Editar</button>
                                    @endcan
                                    @can('delete', $cliente)
                                        <button type="button" wire:click="alternarActivo({{ $cliente->id }})"
                                                class="min-h-11 rounded-md border border-gray-300 bg-white px-3 text-sm font-medium text-gray-900 hover:bg-gray-50">{{ $cliente->activo ? 'Desactivar' : 'Reactivar' }}</button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Móvil: tarjetas con el nombre como título (RF-81) --}}
        <ul class="mt-3 space-y-3 md:hidden" aria-label="Clientes">
            @foreach ($clientes as $cliente)
                <li wire:key="tarjeta-{{ $cliente->id }}" class="rounded-xl border border-gray-200 bg-white px-4 py-3">
                    <p class="font-semibold text-gray-900">{{ $cliente->nombre }}</p>
                    <p class="text-sm text-gray-700">{{ $cliente->rfc ?? 'Sin RFC' }}</p>
                    <p class="text-sm text-gray-700">{{ $cliente->contacto ?? 'Sin contacto' }}</p>
                    <div class="mt-2 flex flex-wrap items-center gap-2 text-sm text-gray-700">
                        <span>{{ $cliente->proyectos_activos }} {{ $cliente->proyectos_activos === 1 ? 'proyecto activo' : 'proyectos activos' }}</span>
                        <x-insignia :color="$cliente->activo ? 'verde' : 'gris'">{{ $cliente->activo ? 'Activo' : 'Inactivo' }}</x-insignia>
                    </div>
                    <div class="mt-3 flex gap-2">
                        @can('update', $cliente)
                            <button type="button" wire:click="abrir({{ $cliente->id }})"
                                    class="min-h-11 flex-1 rounded-md border border-gray-300 bg-white px-3 text-sm font-medium text-gray-900 hover:bg-gray-50">Editar</button>
                        @endcan
                        @can('delete', $cliente)
                            <button type="button" wire:click="alternarActivo({{ $cliente->id }})"
                                    class="min-h-11 flex-1 rounded-md border border-gray-300 bg-white px-3 text-sm font-medium text-gray-900 hover:bg-gray-50">{{ $cliente->activo ? 'Desactivar' : 'Reactivar' }}</button>
                        @endcan
                    </div>
                </li>
            @endforeach
        </ul>

        <x-listado.paginacion :paginador="$clientes" />
    @endif

    @if (auth()->user()->can('create', \App\Models\Cliente::class) || auth()->user()->can('update', new \App\Models\Cliente))
        <x-modal nombre="cliente" :titulo="$clienteId ? 'Editar cliente' : 'Nuevo cliente'" :descartar="true">
            <x-formulario id="f-cliente" wire:submit="guardar" :error-regla="$errorRegla">
                <div>
                    <x-etiqueta para="nombre" obligatorio>Nombre</x-etiqueta>
                    <input id="nombre" type="text" wire:model="nombre" maxlength="120" autocomplete="off" aria-required="true"
                           @error('nombre') aria-invalid="true" aria-describedby="nombre-error" @enderror
                           class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                    <x-error-campo para="nombre" />
                </div>
                <div>
                    <x-etiqueta para="rfc" :obligatorio="false">RFC</x-etiqueta>
                    <input id="rfc" type="text" wire:model="rfc" maxlength="13" autocomplete="off"
                           @error('rfc') aria-invalid="true" aria-describedby="rfc-error" @enderror
                           class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base uppercase shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                    <x-error-campo para="rfc" />
                </div>
                <div>
                    <x-etiqueta para="contacto" :obligatorio="false">Contacto</x-etiqueta>
                    <input id="contacto" type="text" wire:model="contacto" maxlength="120" autocomplete="off"
                           @error('contacto') aria-invalid="true" aria-describedby="contacto-error" @enderror
                           class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                    <x-error-campo para="contacto" />
                </div>
                @can('delete', new \App\Models\Cliente)
                    <div class="flex items-center gap-2 pt-1">
                        <input id="activo" type="checkbox" wire:model="activo" class="h-5 w-5 rounded border-gray-300 text-blue-700 focus:ring-blue-700">
                        <label for="activo" class="text-sm font-medium text-gray-700">Activo</label>
                    </div>
                @endcan
            </x-formulario>

            <x-slot:pie>
                <button type="button" x-on:click="cerrar()"
                        class="min-h-11 rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-900 hover:bg-gray-50">Cancelar</button>
                <x-formulario.pie formulario="f-cliente" :otro="! $clienteId" />
            </x-slot:pie>
        </x-modal>
    @endif
</div>
