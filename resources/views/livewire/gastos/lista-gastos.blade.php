<div>
    <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
        <x-listado.exportar />
        @can('create', \App\Models\Gasto::class)
            <a href="{{ route('gastos.crear') }}"
               class="inline-flex min-h-11 items-center rounded-lg bg-blue-700 px-4 text-sm font-medium text-white hover:bg-blue-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Nuevo gasto</a>
        @endcan
    </div>

    @error('exportar')
        <p class="mb-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">{{ $message }}</p>
    @enderror

    @if ($errorBorrado)
        <p class="mb-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">{{ $errorBorrado }}</p>
    @endif

    <x-listado.barra etiqueta="Buscar en concepto u observaciones" :tamanos="$this->tamanosPagina()"
                     :ordenes="['fecha' => 'Fecha', 'semana' => 'Semana', 'concepto' => 'Concepto', 'importe' => 'Importe', 'estatus' => 'Revisión']"
                     :orden-activo="$ordenActivo" :direccion="$direccionActiva">
        <details class="col-span-6! md:col-span-full" @if ($fichas !== []) open @endif>
            <summary class="inline-flex min-h-11 cursor-pointer items-center text-sm font-medium text-blue-700">Filtros</summary>
            <div class="mt-2 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label for="f-atajo" class="block text-sm font-medium text-gray-700">Fecha</label>
                    <select id="f-atajo" wire:model.live="filtros.atajo" class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                        <option value="">Todos</option>
                        @foreach ($atajos as $clave => $texto)
                            <option value="{{ $clave }}">{{ $texto }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="f-desde" class="block text-sm font-medium text-gray-700">Desde</label>
                    <input id="f-desde" type="date" wire:model.live.debounce.500ms="filtros.desde" class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                </div>
                <div>
                    <label for="f-hasta" class="block text-sm font-medium text-gray-700">Hasta</label>
                    <input id="f-hasta" type="date" wire:model.live.debounce.500ms="filtros.hasta" class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                </div>
                <div>
                    <label for="f-semana" class="block text-sm font-medium text-gray-700">Semana (AAAASS)</label>
                    <input id="f-semana" type="text" wire:model.live.debounce.500ms="filtros.semana" inputmode="numeric" maxlength="6" class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                </div>
                <div>
                    <label for="f-categoria" class="block text-sm font-medium text-gray-700">Categoría</label>
                    <select id="f-categoria" wire:model.live="filtros.categoria" class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                        <option value="">Todos</option>
                        @foreach ($categoriasOpciones as $id => $nombre)
                            <option value="{{ $id }}">{{ $nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="f-grupo" class="block text-sm font-medium text-gray-700">Grupo</label>
                    <select id="f-grupo" wire:model.live="filtros.grupo" class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                        <option value="">Todos</option>
                        @foreach ($gruposOpciones as $grupo)
                            <option value="{{ $grupo->value }}">{{ $grupo->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="f-cuenta" class="block text-sm font-medium text-gray-700">Cuenta</label>
                    <select id="f-cuenta" wire:model.live="filtros.cuenta" class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                        <option value="">Todos</option>
                        @foreach ($cuentasOpciones as $id => $nombre)
                            <option value="{{ $id }}">{{ $nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="f-proyecto" class="block text-sm font-medium text-gray-700">Proyecto</label>
                    <select id="f-proyecto" wire:model.live="filtros.proyecto" class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                        <option value="">Todos</option>
                        <option value="sin">Sin proyecto</option>
                        @foreach ($proyectosOpciones as $id => $nombre)
                            <option value="{{ $id }}">{{ $nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="f-estatus" class="block text-sm font-medium text-gray-700">Revisión</label>
                    <select id="f-estatus" wire:model.live="filtros.estatus" class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                        <option value="">Todos</option>
                        @foreach ($estatusOpciones as $opcion)
                            <option value="{{ $opcion->value }}">{{ $opcion->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="f-minimo" class="block text-sm font-medium text-gray-700">Importe mínimo</label>
                    <input id="f-minimo" type="text" wire:model.live.debounce.500ms="filtros.minimo" inputmode="decimal" placeholder="0.00" class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                </div>
                <div>
                    <label for="f-maximo" class="block text-sm font-medium text-gray-700">Importe máximo</label>
                    <input id="f-maximo" type="text" wire:model.live.debounce.500ms="filtros.maximo" inputmode="decimal" placeholder="0.00" class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                </div>
                <div>
                    <label for="f-adjunto" class="block text-sm font-medium text-gray-700">Adjunto</label>
                    <select id="f-adjunto" wire:model.live="filtros.adjunto" class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                        <option value="">Todos</option>
                        <option value="con">Con adjunto</option>
                        <option value="sin">Sin adjunto</option>
                    </select>
                </div>
                <div>
                    <label for="f-cfdi" class="block text-sm font-medium text-gray-700">CFDI</label>
                    <select id="f-cfdi" wire:model.live="filtros.cfdi" class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                        <option value="">Todos</option>
                        <option value="con">Con CFDI</option>
                        <option value="sin">Sin CFDI</option>
                    </select>
                </div>
                <div>
                    <label for="f-origen" class="block text-sm font-medium text-gray-700">Origen</label>
                    <select id="f-origen" wire:model.live="filtros.origen" class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                        <option value="">Todos</option>
                        <option value="capturado">Capturado</option>
                        <option value="importado">Importado</option>
                    </select>
                </div>
            </div>
        </details>
    </x-listado.barra>

    <x-listado.fichas :fichas="$fichas" />

    @can('create', \App\Models\Gasto::class)
        @if (count($seleccion) > 0)
            <div class="mt-3 rounded-lg border border-blue-200 bg-blue-50 px-4 py-3" role="region" aria-label="Acciones sobre los gastos elegidos">
                <p class="text-sm font-medium text-blue-900" role="status">{{ count($seleccion) === 1 ? '1 gasto elegido' : count($seleccion).' gastos elegidos' }}</p>
                <div class="mt-2 flex flex-wrap gap-2">
                    <button type="button" wire:click="prepararAccionMasiva('asignar_proyecto')" class="min-h-11 rounded-md border border-gray-300 bg-white px-3 text-sm font-medium text-gray-900 hover:bg-gray-50">Asignar proyecto</button>
                    <button type="button" wire:click="prepararAccionMasiva('cambiar_categoria')" class="min-h-11 rounded-md border border-gray-300 bg-white px-3 text-sm font-medium text-gray-900 hover:bg-gray-50">Cambiar categoría</button>
                    <button type="button" wire:click="prepararAccionMasiva('falta_comprobante')" class="min-h-11 rounded-md border border-gray-300 bg-white px-3 text-sm font-medium text-gray-900 hover:bg-gray-50">Falta comprobante</button>
                    @can('delete', new \App\Models\Gasto)
                        <button type="button" wire:click="prepararAccionMasiva('revisado')" class="min-h-11 rounded-md border border-gray-300 bg-white px-3 text-sm font-medium text-gray-900 hover:bg-gray-50">Marcar revisado</button>
                        <button type="button" wire:click="prepararAccionMasiva('eliminar')" class="min-h-11 rounded-md border border-red-300 bg-white px-3 text-sm font-medium text-red-700 hover:bg-red-50">Eliminar</button>
                    @endcan
                    <button type="button" wire:click="limpiarSeleccion" class="min-h-11 px-3 text-sm text-blue-700 hover:underline">Quitar selección</button>
                </div>
            </div>
        @endif
    @endcan

    <x-listado.resumen :total="$gastos->total()" :suma="\App\Support\Formato::moneda($total)" class="mt-3" />

    @if ($gastos->total() === 0)
        <x-listado.vacio plural="gastos" :filtrado="$hayFiltros">
            @can('create', \App\Models\Gasto::class)
                <x-slot:accion>
                    <a href="{{ route('gastos.crear') }}" class="inline-flex min-h-11 items-center rounded-lg bg-blue-700 px-4 text-sm font-medium text-white hover:bg-blue-800">Nuevo gasto</a>
                </x-slot:accion>
            @endcan
        </x-listado.vacio>
    @else
        {{-- Escritorio y tableta: tabla (RF-81) --}}
        <div class="mt-3 hidden overflow-x-auto rounded-lg border border-gray-200 bg-white md:block lg:overflow-visible">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <caption class="sr-only">Lista de gastos</caption>
                <thead class="bg-gray-50 text-left text-gray-600 lg:sticky lg:top-0">
                    <tr>
                        @can('create', \App\Models\Gasto::class)
                            <th scope="col" class="w-12 px-2 py-0">
                                <button type="button" wire:click="seleccionarPagina({{ json_encode($gastos->pluck('id')->all()) }})"
                                        class="min-h-11 whitespace-nowrap px-2 text-xs font-medium text-blue-700 hover:underline">Elegir página</button>
                            </th>
                        @endcan
                        <x-listado.encabezado columna="fecha" :orden="$ordenActivo" :direccion="$direccionActiva">Fecha</x-listado.encabezado>
                        <x-listado.encabezado columna="semana" :orden="$ordenActivo" :direccion="$direccionActiva">Semana</x-listado.encabezado>
                        <x-listado.encabezado columna="concepto" :orden="$ordenActivo" :direccion="$direccionActiva">Concepto</x-listado.encabezado>
                        <x-listado.encabezado columna="importe" :orden="$ordenActivo" :direccion="$direccionActiva" class="text-right">Importe</x-listado.encabezado>
                        <th scope="col" class="px-4 py-3 font-medium">Categoría</th>
                        <th scope="col" class="px-4 py-3 font-medium">Cuenta</th>
                        <th scope="col" class="px-4 py-3 font-medium">Proyecto</th>
                        <th scope="col" class="px-4 py-3 font-medium">Beneficiario</th>
                        <x-listado.encabezado columna="estatus" :orden="$ordenActivo" :direccion="$direccionActiva">Revisión</x-listado.encabezado>
                        <th scope="col" class="px-4 py-3 font-medium">Adjuntos</th>
                        <th scope="col" class="px-4 py-3"><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @foreach ($gastos as $gasto)
                        <tr wire:key="fila-{{ $gasto->id }}">
                            @can('create', \App\Models\Gasto::class)
                                <td class="px-2 py-0">
                                    <label class="flex min-h-11 min-w-11 cursor-pointer items-center justify-center">
                                        <input type="checkbox" wire:model.live="seleccion" value="{{ $gasto->id }}" class="h-5 w-5 rounded border-gray-300 text-blue-700 focus:ring-blue-700">
                                        <span class="sr-only">Elegir el gasto {{ $gasto->concepto }}</span>
                                    </label>
                                </td>
                            @endcan
                            <td class="whitespace-nowrap px-4 py-3 text-gray-700">{{ \App\Support\Formato::fecha($gasto->fecha) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-gray-700">{{ \App\Support\SemanaIso::formatear((int) $gasto->semana_iso) }}</td>
                            <td class="px-4 py-3 font-medium text-gray-900">{{ $gasto->concepto }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-gray-900">{{ \App\Support\Formato::moneda($gasto->importe_con_iva) }}</td>
                            <td class="px-4 py-3 text-gray-700" title="{{ $gasto->categoria->grupo->label() }}">{{ $gasto->categoria->nombre }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $gasto->cuenta->nombre }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $gasto->proyecto?->nombre ?? '—' }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $gasto->beneficiario?->nombre ?? '—' }}</td>
                            <td class="px-4 py-3">
                                <x-insignia :color="match ($gasto->estatus_revision->value) { 'revisado' => 'verde', 'falta_comprobante' => 'rojo', default => 'gris' }">{{ $gasto->estatus_revision->label() }}</x-insignia>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-gray-700">
                                {{ $gasto->adjuntos_count }}@if ($gasto->cfdi_uuid) <x-insignia color="azul" class="ml-1">CFDI</x-insignia>@endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end gap-2">
                                    @can('update', $gasto)
                                        <a href="{{ route('gastos.editar', $gasto) }}"
                                           class="inline-flex min-h-11 items-center rounded-md border border-gray-300 bg-white px-3 text-sm font-medium text-gray-900 hover:bg-gray-50">Editar</a>
                                    @endcan
                                    @can('delete', $gasto)
                                        <button type="button" wire:click="confirmarBorrado({{ $gasto->id }})"
                                                class="min-h-11 rounded-md border border-red-300 bg-white px-3 text-sm font-medium text-red-700 hover:bg-red-50">Eliminar</button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Móvil: tarjetas con el concepto como título (RF-81) --}}
        <ul class="mt-3 space-y-3 md:hidden" aria-label="Gastos">
            @foreach ($gastos as $gasto)
                <li wire:key="tarjeta-{{ $gasto->id }}" class="rounded-xl border border-gray-200 bg-white px-4 py-3">
                    <div class="flex items-start justify-between gap-3">
                        @can('create', \App\Models\Gasto::class)
                            <label class="-ml-2 -mt-2 flex min-h-11 min-w-11 cursor-pointer items-center justify-center">
                                <input type="checkbox" wire:model.live="seleccion" value="{{ $gasto->id }}" class="h-5 w-5 rounded border-gray-300 text-blue-700 focus:ring-blue-700">
                                <span class="sr-only">Elegir el gasto {{ $gasto->concepto }}</span>
                            </label>
                        @endcan
                        <p class="min-w-0 flex-1 font-semibold text-gray-900">{{ $gasto->concepto }}</p>
                        <p class="whitespace-nowrap font-semibold tabular-nums text-gray-900">{{ \App\Support\Formato::moneda($gasto->importe_con_iva) }}</p>
                    </div>
                    <p class="text-sm text-gray-700">{{ \App\Support\Formato::fecha($gasto->fecha) }} · {{ \App\Support\SemanaIso::formatear((int) $gasto->semana_iso) }}</p>
                    <p class="text-sm text-gray-700">{{ $gasto->categoria->nombre }} · {{ $gasto->cuenta->nombre }}</p>
                    <p class="text-sm text-gray-700">{{ $gasto->proyecto?->nombre ?? 'Sin proyecto' }}@if ($gasto->beneficiario) · {{ $gasto->beneficiario->nombre }}@endif</p>
                    <div class="mt-2 flex flex-wrap items-center gap-2 text-sm text-gray-700">
                        <x-insignia :color="match ($gasto->estatus_revision->value) { 'revisado' => 'verde', 'falta_comprobante' => 'rojo', default => 'gris' }">{{ $gasto->estatus_revision->label() }}</x-insignia>
                        <span>{{ $gasto->adjuntos_count === 1 ? '1 adjunto' : $gasto->adjuntos_count.' adjuntos' }}</span>
                        @if ($gasto->cfdi_uuid)<x-insignia color="azul">CFDI</x-insignia>@endif
                    </div>
                    <div class="mt-3 flex gap-2">
                        @can('update', $gasto)
                            <a href="{{ route('gastos.editar', $gasto) }}"
                               class="inline-flex min-h-11 flex-1 items-center justify-center rounded-md border border-gray-300 bg-white px-3 text-sm font-medium text-gray-900 hover:bg-gray-50">Editar</a>
                        @endcan
                        @can('delete', $gasto)
                            <button type="button" wire:click="confirmarBorrado({{ $gasto->id }})"
                                    class="min-h-11 flex-1 rounded-md border border-red-300 bg-white px-3 text-sm font-medium text-red-700 hover:bg-red-50">Eliminar</button>
                        @endcan
                    </div>
                </li>
            @endforeach
        </ul>

        <x-listado.paginacion :paginador="$gastos" />
    @endif

    @can('delete', new \App\Models\Gasto)
        <x-confirmar-borrado nombre="borrar-gasto" registro="gasto" :motivo="true" wire:click="borrarConfirmado">
            @if ($porBorrarGasto)
                <p>{{ \App\Support\Formato::fecha($porBorrarGasto->fecha) }} · {{ $porBorrarGasto->concepto }} · {{ \App\Support\Formato::moneda($porBorrarGasto->importe_con_iva) }}</p>
            @endif
        </x-confirmar-borrado>
    @endcan

    @can('create', \App\Models\Gasto::class)
        <x-modal nombre="accion-masiva" :titulo="match ($accionMasiva) { 'asignar_proyecto' => 'Asignar proyecto', 'cambiar_categoria' => 'Cambiar categoría', 'falta_comprobante' => 'Marcar «falta comprobante»', 'revisado' => 'Marcar como revisados', 'eliminar' => 'Eliminar gastos', default => 'Acción sobre gastos' }" ancho="md">
            <div class="space-y-4 text-sm text-gray-900">
                @if ($errorMasivo)
                    <p class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-red-800" role="alert">{{ $errorMasivo }}</p>
                @endif

                <p>
                    Esto afectará a <strong>{{ count($seleccion) }}</strong> {{ count($seleccion) === 1 ? 'gasto' : 'gastos' }}.
                    @if (in_array($accionMasiva, ['asignar_proyecto', 'cambiar_categoria', 'falta_comprobante'], true) && ! auth()->user()->can('delete', new \App\Models\Gasto))
                        Los gastos ya revisados se omiten.
                    @endif
                </p>

                @if ($accionMasiva === 'asignar_proyecto')
                    <div>
                        <x-etiqueta para="proyectoMasivo" obligatorio>Proyecto</x-etiqueta>
                        <select id="proyectoMasivo" wire:model="proyectoMasivo" aria-required="true" class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                            <option value="">Elige un proyecto</option>
                            @foreach ($proyectosOpciones as $id => $nombre)
                                <option value="{{ $id }}">{{ $nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                @elseif ($accionMasiva === 'cambiar_categoria')
                    <div>
                        <x-etiqueta para="categoriaMasiva" obligatorio>Categoría</x-etiqueta>
                        <select id="categoriaMasiva" wire:model="categoriaMasiva" aria-required="true" class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                            <option value="">Elige una categoría</option>
                            @foreach ($categoriasActivas as $id => $nombre)
                                <option value="{{ $id }}">{{ $nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                @elseif ($accionMasiva === 'eliminar')
                    <div>
                        <label for="motivoMasivo" class="block font-medium">Motivo (opcional)</label>
                        <textarea id="motivoMasivo" rows="3" wire:model="motivoMasivo" class="mt-1 w-full rounded-md border border-gray-300 px-3 py-2"></textarea>
                    </div>
                @endif
            </div>

            <x-slot:pie>
                <button type="button" x-on:click="cerrar(true)" class="min-h-11 rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-900 hover:bg-gray-50">Cancelar</button>
                <button type="button" wire:click="confirmarAccionMasiva" wire:loading.attr="disabled" wire:target="confirmarAccionMasiva"
                        class="min-h-11 rounded-md {{ $accionMasiva === 'eliminar' ? 'bg-red-700 hover:bg-red-800' : 'bg-blue-700 hover:bg-blue-800' }} px-4 py-2 text-sm font-medium text-white disabled:opacity-60">
                    {{ $accionMasiva === 'eliminar' ? 'Eliminar' : 'Confirmar' }}
                </button>
            </x-slot:pie>
        </x-modal>
    @endcan
</div>
