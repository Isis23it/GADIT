<div>
    <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
        <x-listado.exportar />
        @if ($puedeCrear)
            <x-boton-accion :href="route('contratos.crear')">Nuevo contrato</x-boton-accion>
        @endif
    </div>

    @error('exportar')
        <p class="mb-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">{{ $message }}</p>
    @enderror

    <x-listado.barra etiqueta="Buscar por concepto, pedido, proyecto o cliente" :tamanos="$this->tamanosPagina()"
                     :ordenes="['proyecto' => 'Proyecto', 'concepto' => 'Concepto', 'contratado' => 'Contratado', 'neto' => 'Neto', 'por_facturar' => 'Por facturar', 'por_cobrar' => 'Por cobrar']"
                     :orden-activo="$ordenActivo" :direccion="$direccionActiva">
        <details class="col-span-6! md:col-span-full" @if ($fichas !== []) open @endif>
            <summary class="inline-flex min-h-11 cursor-pointer items-center text-sm font-medium text-blue-700">Filtros</summary>
            <div class="mt-2 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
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
                    <label for="f-cliente" class="block text-sm font-medium text-gray-700">Cliente</label>
                    <select id="f-cliente" wire:model.live="filtros.cliente" class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                        <option value="">Todos</option>
                        @foreach ($clientesOpciones as $id => $nombre)
                            <option value="{{ $id }}">{{ $nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="f-tipo" class="block text-sm font-medium text-gray-700">Tipo</label>
                    <select id="f-tipo" wire:model.live="filtros.tipo" class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                        <option value="">Todos</option>
                        @foreach ($tipos as $tipo)
                            <option value="{{ $tipo->value }}">{{ $tipo->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="f-estatus" class="block text-sm font-medium text-gray-700">Estatus</label>
                    <select id="f-estatus" wire:model.live="filtros.estatus" class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                        <option value="">Todos</option>
                        @foreach ($estatuses as $estatus)
                            <option value="{{ $estatus->value }}">{{ $estatus->label() }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </details>
    </x-listado.barra>

    <x-listado.fichas :fichas="$fichas" />

    <x-listado.resumen :total="$contratos->total()" :suma="\App\Support\Formato::moneda($sumas['por_cobrar']).' por cobrar'" class="mt-3" />

    @if ($contratos->total() === 0)
        <x-listado.vacio plural="contratos" :filtrado="$hayFiltros" />
    @else
        {{-- Escritorio y tableta: tabla (RF-81) --}}
        <div class="mt-3 hidden overflow-x-auto rounded-lg border border-gray-200 bg-white md:block">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <caption class="sr-only">Lista de contratos</caption>
                <thead class="bg-gray-50 text-left text-gray-600">
                    <tr>
                        <x-listado.encabezado columna="proyecto" :orden="$ordenActivo" :direccion="$direccionActiva">Proyecto</x-listado.encabezado>
                        <th scope="col" class="px-4 py-3 font-medium">Cliente</th>
                        <th scope="col" class="px-4 py-3 font-medium">Tipo</th>
                        <th scope="col" class="px-4 py-3 font-medium">Pedido</th>
                        <x-listado.encabezado columna="concepto" :orden="$ordenActivo" :direccion="$direccionActiva">Concepto</x-listado.encabezado>
                        <x-listado.encabezado columna="contratado" :orden="$ordenActivo" :direccion="$direccionActiva" class="text-right">Contratado</x-listado.encabezado>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Ajustes</th>
                        <x-listado.encabezado columna="neto" :orden="$ordenActivo" :direccion="$direccionActiva" class="text-right">Neto</x-listado.encabezado>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Facturado</th>
                        <x-listado.encabezado columna="por_facturar" :orden="$ordenActivo" :direccion="$direccionActiva" class="text-right">Por facturar</x-listado.encabezado>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Cobrado</th>
                        <x-listado.encabezado columna="por_cobrar" :orden="$ordenActivo" :direccion="$direccionActiva" class="text-right">Por cobrar</x-listado.encabezado>
                        <th scope="col" class="px-4 py-3 font-medium">Estatus</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @foreach ($contratos as $c)
                        <tr wire:key="fila-{{ $c->contrato_id }}">
                            <td class="px-4 py-3 font-medium text-gray-900">{{ $c->proyecto_nombre }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $c->cliente_nombre }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-gray-700">{{ $c->tipo->label() }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-gray-700">{{ $c->numero_pedido ?? '—' }}</td>
                            <td class="px-4 py-3 text-gray-700"><a href="{{ route('contratos.ver', $c->contrato_id) }}" class="text-blue-700 underline">{{ $c->concepto }}</a></td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-gray-900">{{ \App\Support\Formato::moneda($c->contratado) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-gray-900">{{ \App\Support\Formato::moneda($c->ajustes) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-gray-900">{{ \App\Support\Formato::moneda($c->neto) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-gray-900">{{ \App\Support\Formato::moneda($c->facturado) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-gray-900">{{ \App\Support\Formato::moneda($c->por_facturar) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-gray-900">{{ \App\Support\Formato::moneda($c->cobrado) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-gray-900">{{ \App\Support\Formato::moneda($c->por_cobrar) }}</td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <x-insignia :color="match ($c->estatus) { 'vigente' => 'verde', 'terminado' => 'azul', default => 'gris' }">{{ \App\Enums\EstatusContrato::from($c->estatus)->label() }}</x-insignia>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-gray-50 font-semibold text-gray-900">
                    <tr>
                        <th scope="row" colspan="5" class="px-4 py-3 text-left">Suma de lo filtrado</th>
                        @foreach (['contratado', 'ajustes', 'neto', 'facturado', 'por_facturar', 'cobrado', 'por_cobrar'] as $campo)
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums" data-suma="{{ $campo }}">{{ \App\Support\Formato::moneda($sumas[$campo]) }}</td>
                        @endforeach
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        {{-- Móvil: tarjetas con proyecto y concepto como título (RF-81) --}}
        <ul class="mt-3 space-y-3 md:hidden" aria-label="Contratos">
            @foreach ($contratos as $c)
                <li wire:key="tarjeta-{{ $c->contrato_id }}" class="rounded-xl border border-gray-200 bg-white px-4 py-3">
                    <div class="flex items-start justify-between gap-3">
                        <p class="min-w-0 flex-1 font-semibold text-gray-900">{{ $c->proyecto_nombre }} <span class="font-normal text-gray-700">· <a href="{{ route('contratos.ver', $c->contrato_id) }}" class="inline-flex min-h-11 items-center text-blue-700 underline">{{ $c->concepto }}</a></span></p>
                        <x-insignia :color="match ($c->estatus) { 'vigente' => 'verde', 'terminado' => 'azul', default => 'gris' }">{{ \App\Enums\EstatusContrato::from($c->estatus)->label() }}</x-insignia>
                    </div>
                    <p class="text-sm text-gray-700">{{ $c->cliente_nombre }} · {{ $c->tipo->label() }}@if ($c->numero_pedido) · Pedido {{ $c->numero_pedido }}@endif</p>
                    <dl class="mt-2 grid grid-cols-2 gap-x-3 gap-y-1 text-sm">
                        <dt class="text-gray-600">Neto</dt><dd class="text-right tabular-nums text-gray-900">{{ \App\Support\Formato::moneda($c->neto) }}</dd>
                        <dt class="text-gray-600">Facturado</dt><dd class="text-right tabular-nums text-gray-900">{{ \App\Support\Formato::moneda($c->facturado) }}</dd>
                        <dt class="text-gray-600">Por facturar</dt><dd class="text-right tabular-nums text-gray-900">{{ \App\Support\Formato::moneda($c->por_facturar) }}</dd>
                        <dt class="text-gray-600">Cobrado</dt><dd class="text-right tabular-nums text-gray-900">{{ \App\Support\Formato::moneda($c->cobrado) }}</dd>
                        <dt class="text-gray-600">Por cobrar</dt><dd class="text-right tabular-nums text-gray-900">{{ \App\Support\Formato::moneda($c->por_cobrar) }}</dd>
                    </dl>
                </li>
            @endforeach
        </ul>

        <x-listado.paginacion :paginador="$contratos" />
    @endif
</div>
