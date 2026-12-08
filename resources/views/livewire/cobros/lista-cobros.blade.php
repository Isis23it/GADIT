<div>
    <x-listado.barra etiqueta="Buscar por folio, referencia o UUID del complemento" :tamanos="$this->tamanosPagina()"
                     :ordenes="['fecha' => 'Fecha', 'folio' => 'Folio', 'importe' => 'Importe', 'total' => 'Total']"
                     :orden-activo="$ordenActivo" :direccion="$direccionActiva">
        <details class="col-span-6! md:col-span-full" @if ($fichas !== []) open @endif>
            <summary class="inline-flex min-h-11 cursor-pointer items-center text-sm font-medium text-blue-700">Filtros</summary>
            <div class="mt-2 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <label for="f-desde" class="block text-sm font-medium text-gray-700">Desde</label>
                    <input id="f-desde" type="date" wire:model.live.debounce.500ms="filtros.desde" class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                </div>
                <div>
                    <label for="f-hasta" class="block text-sm font-medium text-gray-700">Hasta</label>
                    <input id="f-hasta" type="date" wire:model.live.debounce.500ms="filtros.hasta" class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                </div>
                <div>
                    <label for="f-cuenta" class="block text-sm font-medium text-gray-700">Cuenta</label>
                    <select id="f-cuenta" wire:model.live="filtros.cuenta" class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                        <option value="">Todas</option>
                        @foreach ($cuentasOpciones as $id => $nombre)
                            <option value="{{ $id }}">{{ $nombre }}</option>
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
                    <label for="f-forma" class="block text-sm font-medium text-gray-700">Forma de pago</label>
                    <select id="f-forma" wire:model.live="filtros.forma" class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                        <option value="">Todas</option>
                        @foreach ($formasPago as $codigo => $nombre)
                            <option value="{{ $codigo }}">{{ $codigo }} · {{ $nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="f-complemento" class="block text-sm font-medium text-gray-700">Complemento</label>
                    <select id="f-complemento" wire:model.live="filtros.complemento" class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                        <option value="">Todos</option>
                        <option value="pendiente">Solo pendientes</option>
                    </select>
                </div>
            </div>
        </details>
    </x-listado.barra>

    <x-listado.fichas :fichas="$fichas" />

    <x-listado.resumen :total="$cobros->total()" :suma="\App\Support\Formato::moneda($sumas['total'])" class="mt-3" />

    @if ($cobros->total() === 0)
        <x-listado.vacio plural="cobros" :filtrado="$hayFiltros" />
    @else
        {{-- Escritorio y tableta: tabla (RF-81) --}}
        <div class="mt-3 hidden overflow-x-auto rounded-lg border border-gray-200 bg-white md:block">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <caption class="sr-only">Lista de cobros</caption>
                <thead class="bg-gray-50 text-left text-gray-600">
                    <tr>
                        <x-listado.encabezado columna="fecha" :orden="$ordenActivo" :direccion="$direccionActiva">Fecha</x-listado.encabezado>
                        <x-listado.encabezado columna="folio" :orden="$ordenActivo" :direccion="$direccionActiva">Folio</x-listado.encabezado>
                        <th scope="col" class="px-4 py-3 font-medium">Cliente</th>
                        <th scope="col" class="px-4 py-3 font-medium">Cuenta</th>
                        <x-listado.encabezado columna="importe" :orden="$ordenActivo" :direccion="$direccionActiva" class="text-right">Importe</x-listado.encabezado>
                        <th scope="col" class="px-4 py-3 text-right font-medium">IVA</th>
                        <x-listado.encabezado columna="total" :orden="$ordenActivo" :direccion="$direccionActiva" class="text-right">Total</x-listado.encabezado>
                        <th scope="col" class="px-4 py-3 font-medium">Forma de pago</th>
                        <th scope="col" class="px-4 py-3 font-medium">Referencia</th>
                        <th scope="col" class="px-4 py-3 font-medium">Complemento</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @foreach ($cobros as $c)
                        @php($complemento = $c->complemento_uuid ? 'Sí' : ($c->factura_metodo === 'PPD' ? 'Pendiente' : 'No aplica'))
                        <tr wire:key="fila-{{ $c->id }}">
                            <td class="whitespace-nowrap px-4 py-3 text-gray-700">{{ \App\Support\Formato::fecha($c->fecha) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 font-medium"><a href="{{ route('facturas.ver', $c->factura_id) }}" class="text-blue-700 underline">{{ $c->factura_folio }}</a></td>
                            <td class="px-4 py-3 text-gray-700">{{ $c->cliente_nombre }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $c->cuenta_nombre }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-gray-900">{{ \App\Support\Formato::moneda($c->importe) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-gray-900">{{ \App\Support\Formato::moneda($c->iva) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-gray-900">{{ \App\Support\Formato::moneda($c->total) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-gray-700">{{ $c->forma_pago ?? '—' }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $c->referencia ?? '—' }}</td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <x-insignia :color="match ($complemento) { 'Sí' => 'verde', 'Pendiente' => 'ambar', default => 'gris' }">{{ $complemento }}</x-insignia>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-gray-50 font-medium text-gray-900">
                    <tr>
                        <th scope="row" colspan="4" class="px-4 py-3 text-left">Suma de lo filtrado</th>
                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums" data-suma="importe">{{ \App\Support\Formato::moneda($sumas['importe']) }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums" data-suma="iva">{{ \App\Support\Formato::moneda($sumas['iva']) }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums" data-suma="total">{{ \App\Support\Formato::moneda($sumas['total']) }}</td>
                        <td colspan="3"></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        {{-- Móvil: tarjetas con folio y cliente como título (RF-81) --}}
        <ul class="mt-3 space-y-3 md:hidden" aria-label="Cobros">
            @foreach ($cobros as $c)
                @php($complemento = $c->complemento_uuid ? 'Sí' : ($c->factura_metodo === 'PPD' ? 'Pendiente' : 'No aplica'))
                <li wire:key="tarjeta-{{ $c->id }}" class="rounded-xl border border-gray-200 bg-white px-4 py-3">
                    <div class="flex items-start justify-between gap-3">
                        <p class="min-w-0 flex-1 font-semibold"><a href="{{ route('facturas.ver', $c->factura_id) }}" class="inline-flex min-h-11 items-center text-blue-700 underline">{{ $c->factura_folio }}</a> <span class="text-gray-900">· {{ $c->cliente_nombre }}</span></p>
                        <p class="whitespace-nowrap font-semibold tabular-nums text-gray-900">{{ \App\Support\Formato::moneda($c->total) }}</p>
                    </div>
                    <p class="text-sm text-gray-700">{{ \App\Support\Formato::fecha($c->fecha) }} · {{ $c->cuenta_nombre }}</p>
                    <p class="text-sm text-gray-700">Importe {{ \App\Support\Formato::moneda($c->importe) }} · IVA {{ \App\Support\Formato::moneda($c->iva) }}</p>
                    @if ($c->forma_pago || $c->referencia)
                        <p class="text-sm text-gray-700">@if ($c->forma_pago)Forma {{ $c->forma_pago }}@endif @if ($c->referencia)· Ref. {{ $c->referencia }}@endif</p>
                    @endif
                    <div class="mt-2">
                        <x-insignia :color="match ($complemento) { 'Sí' => 'verde', 'Pendiente' => 'ambar', default => 'gris' }">Complemento: {{ $complemento }}</x-insignia>
                    </div>
                </li>
            @endforeach
        </ul>

        <x-listado.paginacion :paginador="$cobros" />
    @endif
</div>
