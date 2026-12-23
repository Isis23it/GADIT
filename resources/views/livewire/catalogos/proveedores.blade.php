<div>
    @can('create', \App\Models\Proveedor::class)
        <div class="mb-3 flex justify-end">
            <x-boton-accion wire:click="abrir">Nuevo proveedor</x-boton-accion>
        </div>
    @endcan

    <x-listado.barra etiqueta="Buscar proveedores" :tamanos="$this->tamanosPagina()"
                     :ordenes="['nombre' => 'Nombre', 'rfc' => 'RFC', 'telefono' => 'Teléfono', 'credito' => 'Días de crédito', 'saldo' => 'Saldo por pagar', 'estado' => 'Estado']"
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

    <x-listado.resumen :total="$proveedores->total()" class="mt-3" />

    @if ($proveedores->total() === 0)
        <x-listado.vacio plural="proveedores" :filtrado="$hayFiltros" />
    @else
        {{-- Escritorio y tableta: tabla (RF-81) --}}
        <div class="mt-3 hidden overflow-x-auto rounded-lg border border-gray-200 bg-white md:block">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <caption class="sr-only">Lista de proveedores</caption>
                <thead class="bg-gray-50 text-left text-gray-600">
                    <tr>
                        <x-listado.encabezado columna="nombre" :orden="$ordenActivo" :direccion="$direccion">Nombre</x-listado.encabezado>
                        <x-listado.encabezado columna="rfc" :orden="$ordenActivo" :direccion="$direccion">RFC</x-listado.encabezado>
                        <x-listado.encabezado columna="telefono" :orden="$ordenActivo" :direccion="$direccion">Teléfono</x-listado.encabezado>
                        <x-listado.encabezado columna="credito" :orden="$ordenActivo" :direccion="$direccion">Días de crédito</x-listado.encabezado>
                        <x-listado.encabezado columna="saldo" :orden="$ordenActivo" :direccion="$direccion">Saldo por pagar</x-listado.encabezado>
                        <x-listado.encabezado columna="estado" :orden="$ordenActivo" :direccion="$direccion">Estado</x-listado.encabezado>
                        <th scope="col" class="px-4 py-3"><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @foreach ($proveedores as $proveedor)
                        <tr wire:key="fila-{{ $proveedor->id }}">
                            <td class="px-4 py-3 font-medium text-gray-900">{{ $proveedor->nombre }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $proveedor->rfc ?? '—' }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $proveedor->telefono ?? '—' }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $proveedor->dias_credito ?? '—' }}</td>
                            <td class="px-4 py-3 text-right text-gray-700">{{ \App\Support\Formato::importe($proveedor->saldo_por_pagar) }}</td>
                            <td class="px-4 py-3">
                                <x-insignia :color="$proveedor->activo ? 'verde' : 'gris'">{{ $proveedor->activo ? 'Activo' : 'Inactivo' }}</x-insignia>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end gap-2">
                                    @can('update', $proveedor)
                                        <button type="button" wire:click="abrir({{ $proveedor->id }})"
                                                class="min-h-11 rounded-md border border-gray-300 bg-white px-3 text-sm font-medium text-gray-900 hover:bg-gray-50">Editar</button>
                                    @endcan
                                    @can('delete', $proveedor)
                                        <button type="button" wire:click="alternarActivo({{ $proveedor->id }})"
                                                class="min-h-11 rounded-md border border-gray-300 bg-white px-3 text-sm font-medium text-gray-900 hover:bg-gray-50">{{ $proveedor->activo ? 'Desactivar' : 'Reactivar' }}</button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Móvil: tarjetas con el nombre como título (RF-81) --}}
        <ul class="mt-3 space-y-3 md:hidden" aria-label="Proveedores">
            @foreach ($proveedores as $proveedor)
                <li wire:key="tarjeta-{{ $proveedor->id }}" class="rounded-xl border border-gray-200 bg-white px-4 py-3">
                    <p class="font-semibold text-gray-900">{{ $proveedor->nombre }}</p>
                    <p class="text-sm text-gray-700">{{ $proveedor->rfc ?? 'Sin RFC' }}</p>
                    <p class="text-sm text-gray-700">{{ $proveedor->telefono ?? 'Sin teléfono' }}</p>
                    <div class="mt-2 flex flex-wrap items-center gap-2 text-sm text-gray-700">
                        <span>{{ $proveedor->dias_credito === null ? 'Sin crédito definido' : $proveedor->dias_credito.($proveedor->dias_credito === 1 ? ' día de crédito' : ' días de crédito') }}</span>
                        <x-insignia :color="$proveedor->activo ? 'verde' : 'gris'">{{ $proveedor->activo ? 'Activo' : 'Inactivo' }}</x-insignia>
                    </div>
                    <p class="mt-2 text-sm text-gray-900">Por pagar: <span class="font-semibold">{{ \App\Support\Formato::moneda($proveedor->saldo_por_pagar) }}</span></p>
                    <div class="mt-3 flex gap-2">
                        @can('update', $proveedor)
                            <button type="button" wire:click="abrir({{ $proveedor->id }})"
                                    class="min-h-11 flex-1 rounded-md border border-gray-300 bg-white px-3 text-sm font-medium text-gray-900 hover:bg-gray-50">Editar</button>
                        @endcan
                        @can('delete', $proveedor)
                            <button type="button" wire:click="alternarActivo({{ $proveedor->id }})"
                                    class="min-h-11 flex-1 rounded-md border border-gray-300 bg-white px-3 text-sm font-medium text-gray-900 hover:bg-gray-50">{{ $proveedor->activo ? 'Desactivar' : 'Reactivar' }}</button>
                        @endcan
                    </div>
                </li>
            @endforeach
        </ul>

        <x-listado.paginacion :paginador="$proveedores" />
    @endif

    @if (auth()->user()->can('create', \App\Models\Proveedor::class) || auth()->user()->can('update', new \App\Models\Proveedor))
        <x-modal nombre="proveedor" :titulo="$proveedorId ? 'Editar proveedor' : 'Nuevo proveedor'" :descartar="true">
            <x-formulario id="f-proveedor" wire:submit="guardar" :error-regla="$errorRegla">
                <div>
                    <x-etiqueta para="nombre" obligatorio>Nombre</x-etiqueta>
                    <input id="nombre" type="text" wire:model="nombre" maxlength="140" autocomplete="off" aria-required="true"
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
                    <x-etiqueta para="telefono" :obligatorio="false">Teléfono</x-etiqueta>
                    <input id="telefono" type="tel" wire:model="telefono" maxlength="30" autocomplete="off"
                           @error('telefono') aria-invalid="true" aria-describedby="telefono-error" @enderror
                           class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                    <x-error-campo para="telefono" />
                </div>
                <div>
                    <x-etiqueta para="dias-credito" :obligatorio="false">Días de crédito</x-etiqueta>
                    <input id="dias-credito" type="number" inputmode="numeric" min="0" max="365" step="1" wire:model="diasCredito" autocomplete="off"
                           @error('diasCredito') aria-invalid="true" aria-describedby="diasCredito-error" @enderror
                           class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                    <x-error-campo para="diasCredito" />
                </div>
                <div>
                    <x-etiqueta para="notas" :obligatorio="false">Notas</x-etiqueta>
                    <input id="notas" type="text" wire:model="notas" maxlength="255" autocomplete="off"
                           @error('notas') aria-invalid="true" aria-describedby="notas-error" @enderror
                           class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                    <x-error-campo para="notas" />
                </div>
                @can('delete', new \App\Models\Proveedor)
                    <div>
                        <div class="flex items-center gap-2 pt-1">
                            <input id="activo" type="checkbox" wire:model="activo"
                                   @error('activo') aria-invalid="true" aria-describedby="activo-error" @enderror
                                   class="h-5 w-5 rounded border-gray-300 text-blue-700 focus:ring-blue-700">
                            <label for="activo" class="text-sm font-medium text-gray-700">Activo</label>
                        </div>
                        <x-error-campo para="activo" />
                    </div>
                @endcan
            </x-formulario>

            <x-slot:pie>
                <button type="button" x-on:click="cerrar()"
                        class="min-h-11 rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-900 hover:bg-gray-50">Cancelar</button>
                <x-formulario.pie formulario="f-proveedor" :otro="! $proveedorId" />
            </x-slot:pie>
        </x-modal>
    @endif
</div>
