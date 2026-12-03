<div>
    @can('create', \App\Models\Categoria::class)
        <div class="mb-3 flex justify-end">
            <x-boton-accion wire:click="abrir">Nueva categoría</x-boton-accion>
        </div>
    @endcan

    <x-listado.barra etiqueta="Buscar categorías" :tamanos="$this->tamanosPagina()"
                     :ordenes="['nombre' => 'Nombre', 'grupo' => 'Grupo', 'estado' => 'Estado']"
                     :orden-activo="$ordenActivo" :direccion="$direccion">
        <div>
            <label for="filtro-grupo" class="block text-sm font-medium text-gray-700">Grupo</label>
            <select id="filtro-grupo" wire:model.live="filtros.grupo"
                    class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                <option value="">Todos</option>
                @foreach ($grupos as $g)
                    <option value="{{ $g->value }}">{{ $g->label() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="filtro-estado" class="block text-sm font-medium text-gray-700">Estado</label>
            <select id="filtro-estado" wire:model.live="filtros.estado"
                    class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                <option value="">Todos</option>
                <option value="activa">Activa</option>
                <option value="inactiva">Inactiva</option>
            </select>
        </div>
    </x-listado.barra>

    <x-listado.fichas :fichas="$fichas" />

    <x-listado.resumen :total="$categorias->total()" class="mt-3" />

    @if ($categorias->total() === 0)
        <x-listado.vacio plural="categorías" :filtrado="$hayFiltros" />
    @else
        {{-- Escritorio y tableta: tabla (RF-81) --}}
        <div class="mt-3 hidden overflow-x-auto rounded-lg border border-gray-200 bg-white md:block lg:overflow-visible">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <caption class="sr-only">Lista de categorías</caption>
                <thead class="bg-gray-50 text-left text-gray-600 lg:sticky lg:top-0">
                    <tr>
                        <x-listado.encabezado columna="nombre" :orden="$ordenActivo" :direccion="$direccion">Nombre</x-listado.encabezado>
                        <x-listado.encabezado columna="grupo" :orden="$ordenActivo" :direccion="$direccion">Grupo</x-listado.encabezado>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Gastos</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Total</th>
                        <x-listado.encabezado columna="estado" :orden="$ordenActivo" :direccion="$direccion">Estado</x-listado.encabezado>
                        <th scope="col" class="px-4 py-3"><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @foreach ($categorias as $categoria)
                        <tr wire:key="fila-{{ $categoria->id }}">
                            <td class="px-4 py-3 font-medium text-gray-900">{{ $categoria->nombre }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $categoria->grupo->label() }}</td>
                            <td class="px-4 py-3 text-right text-gray-700">{{ $categoria->gastos_count }}</td>
                            <td class="px-4 py-3 text-right text-gray-700">{{ \App\Support\Formato::moneda($categoria->gastos_sum_importe_con_iva ?? '0.00') }}</td>
                            <td class="px-4 py-3">
                                <x-insignia :color="$categoria->activa ? 'verde' : 'gris'">{{ $categoria->activa ? 'Activa' : 'Inactiva' }}</x-insignia>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end gap-2">
                                    @can('update', $categoria)
                                        <button type="button" wire:click="abrir({{ $categoria->id }})"
                                                class="min-h-11 rounded-md border border-gray-300 bg-white px-3 text-sm font-medium text-gray-900 hover:bg-gray-50">Editar</button>
                                    @endcan
                                    @can('delete', $categoria)
                                        <button type="button" wire:click="alternarActivo({{ $categoria->id }})"
                                                class="min-h-11 rounded-md border border-gray-300 bg-white px-3 text-sm font-medium text-gray-900 hover:bg-gray-50">{{ $categoria->activa ? 'Desactivar' : 'Reactivar' }}</button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Móvil: tarjetas con el nombre como título (RF-81) --}}
        <ul class="mt-3 space-y-3 md:hidden" aria-label="Categorías">
            @foreach ($categorias as $categoria)
                <li wire:key="tarjeta-{{ $categoria->id }}" class="rounded-xl border border-gray-200 bg-white px-4 py-3">
                    <p class="font-semibold text-gray-900">{{ $categoria->nombre }}</p>
                    <p class="text-sm text-gray-700">{{ $categoria->grupo->label() }}</p>
                    <p class="text-sm text-gray-700">
                        {{ $categoria->gastos_count }} {{ $categoria->gastos_count === 1 ? 'gasto' : 'gastos' }}
                        · {{ \App\Support\Formato::moneda($categoria->gastos_sum_importe_con_iva ?? '0.00') }}
                    </p>
                    <div class="mt-2">
                        <x-insignia :color="$categoria->activa ? 'verde' : 'gris'">{{ $categoria->activa ? 'Activa' : 'Inactiva' }}</x-insignia>
                    </div>
                    <div class="mt-3 flex gap-2">
                        @can('update', $categoria)
                            <button type="button" wire:click="abrir({{ $categoria->id }})"
                                    class="min-h-11 flex-1 rounded-md border border-gray-300 bg-white px-3 text-sm font-medium text-gray-900 hover:bg-gray-50">Editar</button>
                        @endcan
                        @can('delete', $categoria)
                            <button type="button" wire:click="alternarActivo({{ $categoria->id }})"
                                    class="min-h-11 flex-1 rounded-md border border-gray-300 bg-white px-3 text-sm font-medium text-gray-900 hover:bg-gray-50">{{ $categoria->activa ? 'Desactivar' : 'Reactivar' }}</button>
                        @endcan
                    </div>
                </li>
            @endforeach
        </ul>

        <x-listado.paginacion :paginador="$categorias" />
    @endif

    @if (auth()->user()->can('create', \App\Models\Categoria::class) || auth()->user()->can('update', new \App\Models\Categoria))
        <x-modal nombre="categoria" :titulo="$categoriaId ? 'Editar categoría' : 'Nueva categoría'" :descartar="true">
            <x-formulario id="f-categoria" wire:submit="guardar" :error-regla="$errorRegla">
                @if ($confirmandoGrupo)
                    <div role="alert" class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">Cambiar el grupo cambia los reportes anteriores: esta categoría {{ $fraseConfirmacion }}. ¿Continuar?</div>
                @endif
                <div>
                    <x-etiqueta para="nombre" obligatorio>Nombre</x-etiqueta>
                    <input id="nombre" type="text" wire:model="nombre" maxlength="80" autocomplete="off" aria-required="true"
                           @error('nombre') aria-invalid="true" aria-describedby="nombre-error" @enderror
                           class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                    <x-error-campo para="nombre" />
                </div>
                <div>
                    <x-etiqueta para="grupo" obligatorio>Grupo</x-etiqueta>
                    <select id="grupo" wire:model="grupo" aria-required="true"
                            @error('grupo') aria-invalid="true" aria-describedby="grupo-error" @enderror
                            class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                        <option value="">Selecciona un grupo</option>
                        @foreach ($grupos as $g)
                            <option value="{{ $g->value }}">{{ $g->label() }}</option>
                        @endforeach
                    </select>
                    <x-error-campo para="grupo" />
                </div>
                <div class="flex items-center gap-2 pt-1">
                    <input id="activa" type="checkbox" wire:model="activa" class="h-5 w-5 rounded border-gray-300 text-blue-700 focus:ring-blue-700">
                    <label for="activa" class="text-sm font-medium text-gray-700">Activa</label>
                </div>
            </x-formulario>

            <x-slot:pie>
                @if ($confirmandoGrupo)
                    <button type="button" wire:click="cancelarCambioDeGrupo"
                            class="min-h-11 rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-900 hover:bg-gray-50">Volver</button>
                    <button type="button" wire:click="confirmarCambioDeGrupo" wire:loading.attr="disabled" wire:target="confirmarCambioDeGrupo"
                            class="min-h-11 rounded-md bg-blue-700 px-4 py-2 text-sm font-medium text-white hover:bg-blue-800 disabled:opacity-50">Sí, cambiar el grupo y guardar</button>
                @else
                    <button type="button" x-on:click="cerrar()"
                            class="min-h-11 rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-900 hover:bg-gray-50">Cancelar</button>
                    <x-formulario.pie formulario="f-categoria" :otro="! $categoriaId" />
                @endif
            </x-slot:pie>
        </x-modal>
    @endif
</div>
