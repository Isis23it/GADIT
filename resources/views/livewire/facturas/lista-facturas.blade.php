<div>
    <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
        <x-listado.exportar />
        @can('create', \App\Models\Factura::class)
            <a href="{{ route('facturas.crear') }}"
               class="inline-flex min-h-11 items-center rounded-lg bg-blue-700 px-4 text-sm font-medium text-white hover:bg-blue-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Nueva factura</a>
        @endcan
    </div>

    @error('exportar')
        <p class="mb-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">{{ $message }}</p>
    @enderror

    @if ($errorAccion)
        <p class="mb-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">{{ $errorAccion }}</p>
    @endif

    <x-listado.barra etiqueta="Buscar por folio, UUID o concepto" :tamanos="$this->tamanosPagina()"
                     :ordenes="['emision' => 'Emisión', 'vencimiento' => 'Vencimiento', 'folio' => 'Folio', 'subtotal' => 'Subtotal', 'total' => 'Total', 'saldo' => 'Saldo']"
                     :orden-activo="$ordenActivo" :direccion="$direccionActiva">
        <details class="col-span-6! md:col-span-full" @if ($fichas !== []) open @endif>
            <summary class="inline-flex min-h-11 cursor-pointer items-center text-sm font-medium text-blue-700">Filtros</summary>
            <div class="mt-2 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label for="f-situacion" class="block text-sm font-medium text-gray-700">Situación</label>
                    <select id="f-situacion" wire:model.live="filtros.situacion" class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                        <option value="">Todos</option>
                        @foreach ($situaciones as $situacion)
                            <option value="{{ $situacion->value }}">{{ $situacion->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="f-cliente" class="block text-sm font-medium text-gray-700">Cliente</label>
                    <select id="f-cliente" wire:model.live="filtros.cliente" class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                        <option value="">Todos</option>
                        @foreach ($clientesOpciones as $id => $nombre)
                            <option value="{{ $id }}">{{ $nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="f-proyecto" class="block text-sm font-medium text-gray-700">Proyecto</label>
                    <select id="f-proyecto" wire:model.live="filtros.proyecto" class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                        <option value="">Todos</option>
                        @foreach ($proyectosOpciones as $id => $nombre)
                            <option value="{{ $id }}">{{ $nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="f-contrato" class="block text-sm font-medium text-gray-700">Contrato</label>
                    <select id="f-contrato" wire:model.live="filtros.contrato" class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                        <option value="">Todos</option>
                        @foreach ($contratosOpciones as $id => $nombre)
                            <option value="{{ $id }}">{{ $nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="f-emision-desde" class="block text-sm font-medium text-gray-700">Emitida desde</label>
                    <input id="f-emision-desde" type="date" wire:model.live.debounce.500ms="filtros.emision_desde" class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                </div>
                <div>
                    <label for="f-emision-hasta" class="block text-sm font-medium text-gray-700">Emitida hasta</label>
                    <input id="f-emision-hasta" type="date" wire:model.live.debounce.500ms="filtros.emision_hasta" class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                </div>
                <div>
                    <label for="f-vence-desde" class="block text-sm font-medium text-gray-700">Vence desde</label>
                    <input id="f-vence-desde" type="date" wire:model.live.debounce.500ms="filtros.vence_desde" class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                </div>
                <div>
                    <label for="f-vence-hasta" class="block text-sm font-medium text-gray-700">Vence hasta</label>
                    <input id="f-vence-hasta" type="date" wire:model.live.debounce.500ms="filtros.vence_hasta" class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                </div>
                <div>
                    <label for="f-metodo" class="block text-sm font-medium text-gray-700">Método de pago</label>
                    <select id="f-metodo" wire:model.live="filtros.metodo" class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                        <option value="">Todos</option>
                        <option value="PUE">PUE · una exhibición</option>
                        <option value="PPD">PPD · parcialidades</option>
                    </select>
                </div>
                <div>
                    <label for="f-saldo" class="block text-sm font-medium text-gray-700">Saldo</label>
                    <select id="f-saldo" wire:model.live="filtros.saldo" class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                        <option value="">Todos</option>
                        <option value="1">Solo con saldo</option>
                    </select>
                </div>
            </div>
        </details>
    </x-listado.barra>

    <x-listado.fichas :fichas="$fichas" />

    <x-listado.resumen :total="$facturas->total()" :suma="\App\Support\Formato::moneda($sumas['total'])" class="mt-3" />

    @if ($facturas->total() === 0)
        <x-listado.vacio plural="facturas" :filtrado="$hayFiltros" />
    @else
        {{-- Escritorio y tableta: tabla (RF-81) --}}
        <div class="mt-3 hidden overflow-x-auto rounded-lg border border-gray-200 bg-white md:block">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <caption class="sr-only">Lista de facturas</caption>
                <thead class="bg-gray-50 text-left text-gray-600">
                    <tr>
                        <x-listado.encabezado columna="folio" :orden="$ordenActivo" :direccion="$direccionActiva">Folio</x-listado.encabezado>
                        <th scope="col" class="px-4 py-3 font-medium">UUID</th>
                        <th scope="col" class="px-4 py-3 font-medium">Cliente</th>
                        <th scope="col" class="px-4 py-3 font-medium">Proyecto</th>
                        <th scope="col" class="px-4 py-3 font-medium">Contrato</th>
                        <th scope="col" class="px-4 py-3 font-medium">Tipo</th>
                        <th scope="col" class="px-4 py-3 font-medium">Concepto</th>
                        <x-listado.encabezado columna="emision" :orden="$ordenActivo" :direccion="$direccionActiva">Emisión</x-listado.encabezado>
                        <x-listado.encabezado columna="vencimiento" :orden="$ordenActivo" :direccion="$direccionActiva">Vencimiento</x-listado.encabezado>
                        <x-listado.encabezado columna="subtotal" :orden="$ordenActivo" :direccion="$direccionActiva" class="text-right">Subtotal</x-listado.encabezado>
                        <th scope="col" class="px-4 py-3 text-right font-medium">IVA</th>
                        <x-listado.encabezado columna="total" :orden="$ordenActivo" :direccion="$direccionActiva" class="text-right">Total</x-listado.encabezado>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Cobrado</th>
                        <x-listado.encabezado columna="saldo" :orden="$ordenActivo" :direccion="$direccionActiva" class="text-right">Saldo</x-listado.encabezado>
                        <th scope="col" class="px-4 py-3 font-medium">Situación</th>
                        <th scope="col" class="px-4 py-3 font-medium">Método</th>
                        <th scope="col" class="px-4 py-3"><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @foreach ($facturas as $f)
                        @php($vencidaParcial = $f->situacion->value === 'parcial' && $f->fecha_vencimiento !== null && $f->fecha_vencimiento->lt($hoy))
                        <tr wire:key="fila-{{ $f->id }}">
                            <td class="whitespace-nowrap px-4 py-3 font-medium"><a href="{{ route('facturas.ver', $f->id) }}" class="text-blue-700 underline">{{ $f->folio }}</a></td>
                            <td class="whitespace-nowrap px-4 py-3 text-gray-700" @if ($f->uuid) title="{{ $f->uuid }}" @endif>{{ $f->uuid ? substr($f->uuid, 0, 8) : '—' }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $f->cliente_nombre }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $f->proyecto_nombre }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $f->contrato_concepto }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-gray-700">{{ $f->tipo->label() }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $f->concepto }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-gray-700">{{ \App\Support\Formato::fecha($f->fecha_emision) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-gray-700">{{ $f->fecha_vencimiento ? \App\Support\Formato::fecha($f->fecha_vencimiento) : '—' }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-gray-900">{{ \App\Support\Formato::moneda($f->subtotal) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-gray-900">{{ \App\Support\Formato::moneda($f->iva) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-gray-900">{{ \App\Support\Formato::moneda($f->total) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-gray-900">{{ \App\Support\Formato::moneda($f->cobrado_total) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-gray-900">{{ \App\Support\Formato::moneda($f->saldo) }}</td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <x-insignia :color="match ($f->situacion->value) { 'cobrada' => 'verde', 'parcial' => 'ambar', 'por_cobrar' => 'azul', 'vencida' => 'rojo', default => 'gris' }">{{ $f->situacion->label() }}</x-insignia>
                                @if ($vencidaParcial)<x-insignia color="rojo" class="ml-1">Vencida</x-insignia>@endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-gray-700">{{ $f->metodo_pago?->value ?? '—' }}</td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end gap-2">
                                    @if ($puedeEditar)
                                        <a href="{{ route('facturas.editar', $f->id) }}"
                                           class="inline-flex min-h-11 items-center rounded-md border border-gray-300 bg-white px-3 text-sm font-medium text-gray-900 hover:bg-gray-50">Editar</a>
                                    @endif
                                    @if ($puedeCobrar && $f->estatus->value === 'emitida' && \App\Support\Dinero::of((string) $f->saldo)->isGreaterThan(\App\Support\Dinero::of('0.01')))
                                        <a href="{{ route('cobros', ['factura' => $f->id]) }}"
                                           class="inline-flex min-h-11 items-center rounded-md border border-gray-300 bg-white px-3 text-sm font-medium text-gray-900 hover:bg-gray-50">Cobrar</a>
                                    @endif
                                    @if ($puedeCancelar)
                                        @if ($f->estatus->value === 'emitida')
                                            <button type="button" wire:click="confirmarCancelacion({{ $f->id }})"
                                                    class="min-h-11 rounded-md border bg-white px-3 text-sm font-medium border-red-300 text-red-700 hover:bg-red-50">Cancelar</button>
                                        @endif
                                    @endif
                                    @if ($puedeReactivar)
                                        @if ($f->estatus->value === 'cancelada')
                                            <button type="button" wire:click="reactivar({{ $f->id }})"
                                                    class="min-h-11 rounded-md border bg-white px-3 text-sm font-medium border-gray-300 text-gray-900 hover:bg-gray-50">Reactivar</button>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-gray-50 font-semibold text-gray-900">
                    <tr>
                        <th scope="row" colspan="9" class="px-4 py-3 text-left">Suma de lo filtrado</th>
                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums">{{ \App\Support\Formato::moneda($sumas['subtotal']) }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums">{{ \App\Support\Formato::moneda($sumas['iva']) }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums">{{ \App\Support\Formato::moneda($sumas['total']) }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums">{{ \App\Support\Formato::moneda($sumas['cobrado']) }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums">{{ \App\Support\Formato::moneda($sumas['saldo']) }}</td>
                        <td colspan="3"></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        {{-- Móvil: tarjetas con el folio como título (RF-81) --}}
        <ul class="mt-3 space-y-3 md:hidden" aria-label="Facturas">
            @foreach ($facturas as $f)
                @php($vencidaParcial = $f->situacion->value === 'parcial' && $f->fecha_vencimiento !== null && $f->fecha_vencimiento->lt($hoy))
                <li wire:key="tarjeta-{{ $f->id }}" class="rounded-xl border border-gray-200 bg-white px-4 py-3">
                    <div class="flex items-start justify-between gap-3">
                        <p class="min-w-0 flex-1 font-semibold"><a href="{{ route('facturas.ver', $f->id) }}" class="inline-flex min-h-11 items-center text-blue-700 underline">{{ $f->folio }}</a></p>
                        <p class="whitespace-nowrap font-semibold tabular-nums text-gray-900">{{ \App\Support\Formato::moneda($f->total) }}</p>
                    </div>
                    <p class="text-sm text-gray-700">{{ $f->cliente_nombre }} · {{ $f->proyecto_nombre }}</p>
                    <p class="text-sm text-gray-700">{{ $f->concepto }}</p>
                    <p class="text-sm text-gray-700">Emitida {{ \App\Support\Formato::fecha($f->fecha_emision) }}@if ($f->fecha_vencimiento) · Vence {{ \App\Support\Formato::fecha($f->fecha_vencimiento) }}@endif</p>
                    <p class="text-sm text-gray-700">Cobrado {{ \App\Support\Formato::moneda($f->cobrado_total) }} · Saldo {{ \App\Support\Formato::moneda($f->saldo) }}</p>
                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        <x-insignia :color="match ($f->situacion->value) { 'cobrada' => 'verde', 'parcial' => 'ambar', 'por_cobrar' => 'azul', 'vencida' => 'rojo', default => 'gris' }">{{ $f->situacion->label() }}</x-insignia>
                        @if ($vencidaParcial)<x-insignia color="rojo">Vencida</x-insignia>@endif
                    </div>
                    <div class="mt-3 flex gap-2">
                        @if ($puedeEditar)
                                        <a href="{{ route('facturas.editar', $f->id) }}"
                                           class="inline-flex min-h-11 flex-1 items-center justify-center rounded-md border border-gray-300 bg-white px-3 text-sm font-medium text-gray-900 hover:bg-gray-50">Editar</a>
                                    @endif
                        @if ($puedeCobrar && $f->estatus->value === 'emitida' && \App\Support\Dinero::of((string) $f->saldo)->isGreaterThan(\App\Support\Dinero::of('0.01')))
                            <a href="{{ route('cobros', ['factura' => $f->id]) }}"
                               class="inline-flex min-h-11 flex-1 items-center justify-center rounded-md border border-gray-300 bg-white px-3 text-sm font-medium text-gray-900 hover:bg-gray-50">Cobrar</a>
                        @endif
                                    @if ($puedeCancelar)
                                        @if ($f->estatus->value === 'emitida')
                                            <button type="button" wire:click="confirmarCancelacion({{ $f->id }})"
                                                    class="min-h-11 flex-1 rounded-md border bg-white px-3 text-sm font-medium border-red-300 text-red-700 hover:bg-red-50">Cancelar</button>
                                        @endif
                                    @endif
                                    @if ($puedeReactivar)
                                        @if ($f->estatus->value === 'cancelada')
                                            <button type="button" wire:click="reactivar({{ $f->id }})"
                                                    class="min-h-11 flex-1 rounded-md border bg-white px-3 text-sm font-medium border-gray-300 text-gray-900 hover:bg-gray-50">Reactivar</button>
                                        @endif
                                    @endif
                    </div>
                </li>
            @endforeach
        </ul>

        <x-listado.paginacion :paginador="$facturas" />
    @endif

    @can('delete', new \App\Models\Factura)
        <x-modal nombre="cancelar-factura" titulo="¿Cancelar factura?" ancho="md">
            <div class="space-y-4 text-sm text-gray-900">
                @if ($errorCancelar)
                    <p class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-red-800" role="alert">{{ $errorCancelar }}</p>
                @endif
                <p>La factura quedará cancelada y su saldo dejará de contar. Un administrador puede reactivarla después.</p>
                <div>
                    <x-etiqueta para="motivoCancelacion" obligatorio>Motivo</x-etiqueta>
                    <textarea id="motivoCancelacion" rows="3" wire:model="motivoCancelacion" aria-required="true" class="mt-1 w-full rounded-md border border-gray-300 px-3 py-2"></textarea>
                </div>
            </div>

            <x-slot:pie>
                <button type="button" x-on:click="cerrar(true)" class="min-h-11 rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-900 hover:bg-gray-50">Volver</button>
                <button type="button" wire:click="cancelar" wire:loading.attr="disabled" wire:target="cancelar"
                        class="min-h-11 rounded-md bg-red-700 px-4 py-2 text-sm font-medium text-white hover:bg-red-800 disabled:opacity-60">Cancelar factura</button>
            </x-slot:pie>
        </x-modal>
    @endcan
</div>
