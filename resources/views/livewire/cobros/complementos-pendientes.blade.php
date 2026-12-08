<div>
    @if ($puedeRegistrar)
        <div class="mb-3 flex justify-end">
            <button type="button" wire:click="abrirRegistro" @disabled($seleccion === [])
                    class="min-h-11 rounded-lg bg-indigo-700 px-4 text-sm font-medium text-white hover:bg-indigo-800 disabled:cursor-not-allowed disabled:opacity-50">Registrar complemento{{ $seleccion !== [] ? ' ('.count($seleccion).')' : '' }}</button>
        </div>
    @endif

    <x-listado.barra etiqueta="Buscar por folio, UUID de la factura o cliente" :tamanos="$this->tamanosPagina()"
                     :ordenes="['fecha' => 'Fecha del cobro', 'folio' => 'Folio', 'monto' => 'Monto']"
                     :orden-activo="$ordenActivo" :direccion="$direccionActiva">
        <details class="col-span-6! md:col-span-full" @if ($fichas !== []) open @endif>
            <summary class="inline-flex min-h-11 cursor-pointer items-center text-sm font-medium text-blue-700">Filtros</summary>
            <div class="mt-2 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <label for="f-cliente" class="block text-sm font-medium text-gray-700">Cliente</label>
                    <select id="f-cliente" wire:model.live="filtros.cliente" class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                        <option value="">Todos</option>
                        @foreach ($clientesOpciones as $id => $nombre)
                            <option value="{{ $id }}">{{ $nombre }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </details>
    </x-listado.barra>

    <x-listado.fichas :fichas="$fichas" />

    <x-listado.resumen :total="$pendientes->total()" :suma="$suma" class="mt-3" />

    @if ($pendientes->total() === 0)
        <x-listado.vacio plural="complementos pendientes" :filtrado="$hayFiltros" />
    @else
        {{-- Escritorio y tableta: tabla (RF-81) --}}
        <div class="mt-3 hidden overflow-x-auto rounded-lg border border-gray-200 bg-white md:block">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <caption class="sr-only">Cobros con complemento de pago pendiente</caption>
                <thead class="bg-gray-50 text-left text-gray-600">
                    <tr>
                        @if ($puedeRegistrar)
                            <th scope="col" class="px-4 py-3"><span class="sr-only">Elegir</span></th>
                        @endif
                        <x-listado.encabezado columna="folio" :orden="$ordenActivo" :direccion="$direccionActiva">Folio</x-listado.encabezado>
                        <th scope="col" class="px-4 py-3 font-medium">UUID de la factura</th>
                        <th scope="col" class="px-4 py-3 font-medium">Cliente</th>
                        <x-listado.encabezado columna="fecha" :orden="$ordenActivo" :direccion="$direccionActiva">Fecha del cobro</x-listado.encabezado>
                        <x-listado.encabezado columna="monto" :orden="$ordenActivo" :direccion="$direccionActiva" class="text-right">Monto</x-listado.encabezado>
                        <th scope="col" class="px-4 py-3 font-medium">Forma de pago</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Días</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @foreach ($pendientes as $p)
                        @php($dias = max(0, (int) $p->fecha->diffInDays($hoy)))
                        @php($alerta = $diasAlerta !== null && $dias >= $diasAlerta)
                        <tr wire:key="fila-{{ $p->cobro_id }}" @class(['bg-red-50' => $alerta])>
                            @if ($puedeRegistrar)
                                <td class="px-4 py-1">
                                    <input type="checkbox" wire:model.live="seleccion" value="{{ $p->cobro_id }}" id="sel-{{ $p->cobro_id }}"
                                           aria-label="Elegir el cobro de la factura {{ $p->folio }}"
                                           class="size-6 rounded border-gray-300 text-indigo-700 focus:ring-2 focus:ring-blue-700">
                                </td>
                            @endif
                            <td class="whitespace-nowrap px-4 py-3 font-medium"><a href="{{ route('facturas.ver', $p->factura_id) }}" class="text-blue-700 underline">{{ $p->folio }}</a></td>
                            <td class="px-4 py-3 font-mono text-xs text-gray-700">{{ $p->factura_uuid ?? '—' }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $p->cliente_nombre }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-gray-700">{{ \App\Support\Formato::fecha($p->fecha) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-gray-900">{{ \App\Support\Formato::moneda($p->monto) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-gray-700">{{ $p->forma_pago ?? '—' }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums">
                                @if ($alerta)
                                    <x-insignia color="rojo" data-alerta="si">{{ $dias }} días</x-insignia>
                                @else
                                    <span class="text-gray-700">{{ $dias }} {{ $dias === 1 ? 'día' : 'días' }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Móvil: tarjetas con folio y cliente como título (RF-81) --}}
        <ul class="mt-3 space-y-3 md:hidden" aria-label="Complementos pendientes">
            @foreach ($pendientes as $p)
                @php($dias = max(0, (int) $p->fecha->diffInDays($hoy)))
                @php($alerta = $diasAlerta !== null && $dias >= $diasAlerta)
                <li wire:key="tarjeta-{{ $p->cobro_id }}" @class(['rounded-xl border bg-white px-4 py-3', 'border-red-300' => $alerta, 'border-gray-200' => ! $alerta])>
                    <div class="flex items-start justify-between gap-3">
                        @if ($puedeRegistrar)
                            <input type="checkbox" wire:model.live="seleccion" value="{{ $p->cobro_id }}" id="selm-{{ $p->cobro_id }}"
                                   aria-label="Elegir el cobro de la factura {{ $p->folio }}"
                                   class="mt-2 size-6 shrink-0 rounded border-gray-300 text-indigo-700 focus:ring-2 focus:ring-blue-700">
                        @endif
                        <p class="min-w-0 flex-1 font-semibold"><a href="{{ route('facturas.ver', $p->factura_id) }}" class="inline-flex min-h-11 items-center text-blue-700 underline">{{ $p->folio }}</a> <span class="text-gray-900">· {{ $p->cliente_nombre }}</span></p>
                        <p class="whitespace-nowrap font-semibold tabular-nums text-gray-900">{{ \App\Support\Formato::moneda($p->monto) }}</p>
                    </div>
                    <p class="text-sm text-gray-700">Cobro del {{ \App\Support\Formato::fecha($p->fecha) }} · forma {{ $p->forma_pago ?? '—' }}</p>
                    <p class="break-all font-mono text-xs text-gray-600">{{ $p->factura_uuid ?? '' }}</p>
                    <div class="mt-2">
                        <x-insignia :color="$alerta ? 'rojo' : 'ambar'">{{ $dias }} {{ $dias === 1 ? 'día' : 'días' }} sin complemento</x-insignia>
                    </div>
                </li>
            @endforeach
        </ul>

        <x-listado.paginacion :paginador="$pendientes" />
    @endif

    @if ($puedeRegistrar)
        <x-modal nombre="complemento" titulo="Registrar complemento de pago" :descartar="true" ancho="md">
            <x-formulario id="f-complemento" wire:submit="guardar" :error-regla="$errorRegla">
                <p class="text-sm text-gray-700">Se asignará el mismo UUID a {{ count($seleccion) === 1 ? 'el cobro elegido' : count($seleccion).' cobros elegidos' }}.</p>
                <div>
                    <x-etiqueta para="complementoUuid" obligatorio>UUID del complemento de pago</x-etiqueta>
                    <input id="complementoUuid" type="text" wire:model="complementoUuid" maxlength="36" autocomplete="off" aria-required="true"
                           @error('complementoUuid') aria-invalid="true" aria-describedby="complementoUuid-error" @enderror
                           class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                    <x-error-campo para="complementoUuid" />
                </div>
            </x-formulario>

            <x-slot:pie>
                <button type="button" x-on:click="cerrar()"
                        class="min-h-11 rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-900 hover:bg-gray-50">Cancelar</button>
                <x-formulario.pie formulario="f-complemento" />
            </x-slot:pie>
        </x-modal>
    @endif
</div>
