<div>
    {{-- ── Selector de periodo ──────────────────────────────────────────────── --}}
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div></div>
        <div class="flex items-center gap-2">
            <label for="periodo" class="text-sm font-medium text-gray-700">Periodo:</label>
            <select id="periodo" wire:model.live="periodo"
                    class="min-h-9 rounded-lg border border-gray-300 px-3 text-sm shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700">
                @if ($this->esCompleto())
                    <option value="">Todo el tiempo</option>
                @endif
                <option value="semana_actual">Esta semana</option>
                <option value="mes_actual">Este mes</option>
                @if ($this->esCompleto())
                    <option value="mes_pasado">Mes pasado</option>
                    <option value="tres_meses">Últimos 3 meses</option>
                    <option value="este_año">Este año</option>
                @endif
            </select>
        </div>
    </div>

    {{-- ── Tarjetas de métricas ─────────────────────────────────────────────── --}}
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">

        @if ($this->esCompleto())
        <div class="rounded-xl border border-gray-200 bg-white px-4 py-3">
            <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Contratado</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ $fmt::moneda($this->resumen->contratado_sin_iva) }}</p>
            <p class="mt-0.5 text-xs text-gray-500">Sin IVA</p>
        </div>
        @endif

        <div class="rounded-xl border border-gray-200 bg-white px-4 py-3">
            <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Facturado</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ $fmt::moneda($this->resumen->facturado_sin_iva) }}</p>
            <p class="mt-0.5 text-xs text-gray-500">Sin IVA</p>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white px-4 py-3">
            <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Cobrado</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ $fmt::moneda($this->resumen->cobrado_sin_iva) }}</p>
            <p class="mt-0.5 text-xs text-gray-500">Sin IVA</p>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white px-4 py-3">
            <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Por cobrar</p>
            @php($porCobrar = bcsub((string)$this->resumen->facturado_sin_iva, (string)$this->resumen->cobrado_sin_iva, 2))
            <p class="mt-1 text-xl font-bold text-gray-900">{{ $fmt::moneda($porCobrar) }}</p>
            <p class="mt-0.5 text-xs text-gray-500">Facturado menos cobrado</p>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white px-4 py-3">
            <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Vencido</p>
            <p class="mt-1 text-xl font-bold {{ (float)$this->vencidas->monto > 0 ? 'text-red-700' : 'text-gray-900' }}">
                {{ $fmt::moneda($this->vencidas->monto) }}
            </p>
            <p class="mt-0.5 text-xs text-gray-500">{{ $this->vencidas->conteo }} {{ $this->vencidas->conteo == 1 ? 'factura' : 'facturas' }}</p>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white px-4 py-3">
            <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Gastos del periodo</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ $fmt::moneda($this->gastosPeriodo) }}</p>
            <p class="mt-0.5 text-xs text-gray-500">Con IVA</p>
        </div>

        @if ($this->esCompleto())
        <div class="rounded-xl border border-gray-200 bg-white px-4 py-3">
            <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Gastos acumulados</p>
            <p class="mt-1 text-xl font-bold text-gray-900">{{ $fmt::moneda($this->resumen->gastos_total) }}</p>
            <p class="mt-0.5 text-xs text-gray-500">Con IVA, todo el tiempo</p>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white px-4 py-3">
            <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Por pagar</p>
            <p class="mt-1 text-xl font-bold {{ (float)$this->resumen->cxp_saldo > 0 ? 'text-amber-700' : 'text-gray-900' }}">
                {{ $fmt::moneda($this->resumen->cxp_saldo) }}
            </p>
            <p class="mt-0.5 text-xs text-gray-500">Proveedores vigentes</p>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white px-4 py-3">
            <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Utilidad de caja</p>
            <p class="mt-1 text-xl font-bold {{ (float)$this->resumen->utilidad_caja < 0 ? 'text-red-700' : 'text-gray-900' }}">
                {{ $fmt::moneda($this->resumen->utilidad_caja) }}
            </p>
            <p class="mt-0.5 text-xs text-gray-500">Cobrado − gastos − CxP</p>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white px-4 py-3 sm:col-span-2 lg:col-span-1">
            <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Utilidad antes de reparto</p>
            <p class="mt-1 text-xl font-bold {{ (float)$this->resumen->utilidad_antes_reparto < 0 ? 'text-red-700' : 'text-gray-900' }}">
                {{ $fmt::moneda($this->resumen->utilidad_antes_reparto) }}
            </p>
            <p class="mt-0.5 text-xs text-gray-500">Repartido: {{ $fmt::moneda($this->resumen->reparto_pagado) }}</p>
        </div>
        @endif
    </div>

    {{-- ── Alertas ──────────────────────────────────────────────────────────── --}}
    <div class="mt-4 flex flex-wrap gap-2" aria-label="Alertas">
        @foreach ($etiquetasAlertas as $clave => $etiqueta)
            @if (isset($this->alertas[$clave]))
                @php($n = $this->alertas[$clave])
                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-sm font-medium
                    {{ $n > 0 ? 'bg-red-50 text-red-700 ring-1 ring-red-200' : 'bg-gray-100 text-gray-500' }}">
                    {{ $etiqueta }}
                    <span class="rounded-full px-1.5 text-xs font-bold
                        {{ $n > 0 ? 'bg-red-100 text-red-800' : 'bg-gray-200 text-gray-600' }}">
                        {{ $n }}
                    </span>
                </span>
            @endif
        @endforeach
    </div>

    {{-- ── Gráficas ─────────────────────────────────────────────────────────── --}}
    <div class="mt-6 grid grid-cols-1 gap-4 lg:grid-cols-2">

        {{-- Gastos por semana (últimas 12) — estático, no cambia con el periodo --}}
        <div class="rounded-xl border border-gray-200 bg-white p-4"
             wire:ignore
             x-data
             x-init="
                 const datos = @js($this->gastosSemana->toArray());
                 window._chartSemana?.destroy();
                 window._chartSemana = new Chart($refs.canvasSemana, {
                     type: 'bar',
                     data: {
                         labels: datos.map(d => d.desde ?? d.semana_iso),
                         datasets: [{
                             label: 'Gasto semana',
                             data: datos.map(d => parseFloat(d.total)),
                             backgroundColor: 'rgba(29, 78, 216, 0.7)',
                             borderRadius: 4,
                         }]
                     },
                     options: {
                         responsive: true,
                         plugins: { legend: { display: false } },
                         scales: { y: { beginAtZero: true, ticks: { callback: v => '$' + v.toLocaleString() } } }
                     }
                 });
             ">
            <p class="mb-3 text-sm font-semibold text-gray-700">Gastos por semana</p>
            <canvas x-ref="canvasSemana" height="200" aria-label="Gasto por semana — últimas 12 semanas"></canvas>
        </div>

        {{-- Gasto por grupo — reactivo al periodo --}}
        <div class="rounded-xl border border-gray-200 bg-white p-4"
             wire:key="chart-grupos-{{ $periodo }}"
             x-data
             x-init="
                 const datos = @js($this->gastosPorGrupo->toArray());
                 window._chartGrupos?.destroy();
                 window._chartGrupos = new Chart($refs.canvasGrupos, {
                     type: 'bar',
                     data: {
                         labels: datos.map(d => d.label),
                         datasets: [{
                             data: datos.map(d => parseFloat(d.total)),
                             backgroundColor: 'rgba(5, 150, 105, 0.7)',
                             borderRadius: 4,
                         }]
                     },
                     options: {
                         indexAxis: 'y',
                         responsive: true,
                         plugins: { legend: { display: false } },
                         scales: { x: { beginAtZero: true, ticks: { callback: v => '$' + v.toLocaleString() } } }
                     }
                 });
             ">
            <p class="mb-3 text-sm font-semibold text-gray-700">Gasto por grupo</p>
            <canvas x-ref="canvasGrupos" height="200" aria-label="Gasto por grupo de categoría"></canvas>
        </div>

        {{-- Facturado y cobrado por mes (últimos 12) — estático, todos los roles --}}
        <div class="rounded-xl border border-gray-200 bg-white p-4 lg:col-span-2"
             wire:ignore
             x-data
             x-init="
                 const datos = @js($this->facturadoCobradoMensual->toArray());
                 window._chartFacCob?.destroy();
                 window._chartFacCob = new Chart($refs.canvasFacCob, {
                     type: 'bar',
                     data: {
                         labels: datos.map(d => d.label),
                         datasets: [
                             { label: 'Facturado', data: datos.map(d => parseFloat(d.facturado)), backgroundColor: 'rgba(29, 78, 216, 0.7)', borderRadius: 4 },
                             { label: 'Cobrado', data: datos.map(d => parseFloat(d.cobrado)), backgroundColor: 'rgba(5, 150, 105, 0.7)', borderRadius: 4 }
                         ]
                     },
                     options: {
                         responsive: true,
                         aspectRatio: window.innerWidth < 768 ? 1.2 : 2,
                         plugins: { legend: { position: 'top' } },
                         scales: { y: { beginAtZero: true, ticks: { callback: v => '$' + v.toLocaleString() } } }
                     }
                 });
             ">
            <p class="mb-3 text-sm font-semibold text-gray-700">Facturado y cobrado por mes</p>
            <canvas x-ref="canvasFacCob" height="150" aria-label="Facturado y cobrado por mes, últimos 12 meses, sin IVA"></canvas>
            <table class="sr-only">
                <caption>Facturado y cobrado por mes, sin IVA</caption>
                <thead><tr><th scope="col">Mes</th><th scope="col">Facturado</th><th scope="col">Cobrado</th></tr></thead>
                <tbody>
                    @foreach ($this->facturadoCobradoMensual as $fila)
                        <tr><th scope="row">{{ $fila['label'] }}</th><td>{{ $fmt::moneda($fila['facturado']) }}</td><td>{{ $fmt::moneda($fila['cobrado']) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($this->esCompleto())
        {{-- Rentabilidad por proyecto — estático --}}
        <div class="rounded-xl border border-gray-200 bg-white p-4 lg:col-span-2"
             wire:ignore
             x-data
             x-init="
                 const datos = @js($this->rentabilidad->toArray());
                 window._chartRent?.destroy();
                 window._chartRent = new Chart($refs.canvasRent, {
                     type: 'bar',
                     data: {
                         labels: datos.map(d => d.proyecto ?? '(sin proyecto)'),
                         datasets: [
                             {
                                 label: 'Cobrado con IVA',
                                 data: datos.map(d => parseFloat(d.cobrado_con_iva)),
                                 backgroundColor: 'rgba(29, 78, 216, 0.7)',
                                 borderRadius: 4,
                             },
                             {
                                 label: 'Gastos con IVA',
                                 data: datos.map(d => parseFloat(d.gastos_con_iva)),
                                 backgroundColor: 'rgba(220, 38, 38, 0.6)',
                                 borderRadius: 4,
                             }
                         ]
                     },
                     options: {
                         responsive: true,
                         aspectRatio: window.innerWidth < 768 ? 1.2 : 2,
                         plugins: { legend: { position: 'top' } },
                         scales: { y: { beginAtZero: true, ticks: { callback: v => '$' + v.toLocaleString() } } }
                     }
                 });
             ">
            <p class="mb-3 text-sm font-semibold text-gray-700">Rentabilidad por proyecto</p>
            <canvas x-ref="canvasRent" height="150" aria-label="Rentabilidad por proyecto"></canvas>
        </div>
        @endif
    </div>

    {{-- ── Tablas ───────────────────────────────────────────────────────────── --}}
    <div class="mt-6 grid grid-cols-1 gap-4 lg:grid-cols-2">

        {{-- Contratos --}}
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white">
            <div class="border-b border-gray-200 px-4 py-3">
                <p class="text-sm font-semibold text-gray-700">Contratos</p>
            </div>
            @if ($this->contratos->isEmpty())
                <p class="px-4 py-6 text-sm text-gray-500">Sin contratos registrados.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-xs sm:text-sm">
                        <caption class="sr-only">Lista de contratos</caption>
                        <thead class="bg-gray-50 text-left text-xs font-medium uppercase tracking-wide text-gray-500">
                            <tr>
                                <th scope="col" class="px-2 py-2 sm:px-4">Concepto</th>
                                <th scope="col" class="px-2 py-2 sm:px-4 text-right">Facturado</th>
                                <th scope="col" class="px-2 py-2 sm:px-4 text-right">Cobrado</th>
                                <th scope="col" class="px-2 py-2 sm:px-4 text-right">Por cobrar</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @foreach ($this->contratos as $contrato)
                                <tr wire:key="contrato-{{ $contrato->contrato_id }}">
                                    <td class="px-2 py-2 sm:px-4 text-gray-900">
                                        {{ $contrato->concepto }}
                                        @if ($contrato->numero_pedido)
                                            <span class="ml-1 text-xs text-gray-500">{{ $contrato->numero_pedido }}</span>
                                        @endif
                                    </td>
                                    <td class="px-2 py-2 sm:px-4 text-right text-gray-700">{{ $fmt::importe($contrato->facturado) }}</td>
                                    <td class="px-2 py-2 sm:px-4 text-right text-gray-700">{{ $fmt::importe($contrato->cobrado) }}</td>
                                    <td class="px-2 py-2 sm:px-4 text-right font-medium {{ (float)$contrato->por_cobrar > 0 ? 'text-amber-700' : 'text-gray-700' }}">
                                        {{ $fmt::importe($contrato->por_cobrar) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Facturas con saldo --}}
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white">
            <div class="border-b border-gray-200 px-4 py-3">
                <p class="text-sm font-semibold text-gray-700">Facturas con saldo pendiente</p>
            </div>
            @if ($this->facturasConSaldo->isEmpty())
                <p class="px-4 py-6 text-sm text-gray-500">Todas las facturas están cobradas.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-xs sm:text-sm">
                        <caption class="sr-only">Facturas con saldo pendiente</caption>
                        <thead class="bg-gray-50 text-left text-xs font-medium uppercase tracking-wide text-gray-500">
                            <tr>
                                <th scope="col" class="px-2 py-2 sm:px-4">Folio</th>
                                <th scope="col" class="px-2 py-2 sm:px-4 text-right">Saldo</th>
                                <th scope="col" class="px-2 py-2 sm:px-4">Vencimiento</th>
                                <th scope="col" class="px-2 py-2 sm:px-4">Situación</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @foreach ($this->facturasConSaldo as $factura)
                                <tr wire:key="factura-{{ $factura->id }}">
                                    <td class="px-2 py-2 sm:px-4 font-medium text-gray-900">{{ $factura->folio }}</td>
                                    <td class="px-2 py-2 sm:px-4 text-right text-gray-700">{{ $fmt::importe($factura->saldo) }}</td>
                                    <td class="px-2 py-2 sm:px-4 text-gray-700">{{ $fmt::fecha($factura->fecha_vencimiento) ?: '—' }}</td>
                                    <td class="px-2 py-2 sm:px-4">
                                        @php($situacion = $factura->situacion instanceof \App\Enums\SituacionFactura ? $factura->situacion : \App\Enums\SituacionFactura::from((string)$factura->situacion))
                                        <x-insignia :color="$situacion === \App\Enums\SituacionFactura::Vencida ? 'rojo' : 'ambar'">
                                            {{ $situacion->label() }}
                                        </x-insignia>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    @if ($this->esCompleto())
    <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2">

        {{-- Dónde está el dinero --}}
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white">
            <div class="border-b border-gray-200 px-4 py-3">
                <p class="text-sm font-semibold text-gray-700">Dónde está el dinero</p>
            </div>
            @if ($this->saldoCuentas->isEmpty())
                <p class="px-4 py-6 text-sm text-gray-500">Sin cuentas registradas.</p>
            @else
                <table class="min-w-full divide-y divide-gray-200 text-xs sm:text-sm">
                    <caption class="sr-only">Saldo por cuenta</caption>
                    <thead class="bg-gray-50 text-left text-xs font-medium uppercase tracking-wide text-gray-500">
                        <tr>
                            <th scope="col" class="px-2 py-2 sm:px-4">Cuenta</th>
                            <th scope="col" class="px-2 py-2 sm:px-4">Tipo</th>
                            <th scope="col" class="px-2 py-2 sm:px-4 text-right">Saldo</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @foreach ($this->saldoCuentas as $cuenta)
                            <tr wire:key="cuenta-{{ $cuenta->cuenta_id }}">
                                <td class="px-2 py-2 sm:px-4 font-medium text-gray-900">{{ $cuenta->nombre }}</td>
                                <td class="px-2 py-2 sm:px-4 text-gray-500">{{ $cuenta->tipo->label() }}</td>
                                <td class="px-2 py-2 sm:px-4 text-right font-medium {{ bccomp((string)$cuenta->saldo, '0', 2) < 0 ? 'text-red-700' : 'text-gray-900' }}">
                                    {{ $fmt::moneda($cuenta->saldo) }}
                                </td>
                            </tr>
                        @endforeach
                        <tr class="bg-gray-50">
                            <td colspan="2" class="px-2 py-2 sm:px-4 text-xs font-semibold uppercase tracking-wide text-gray-500">Total</td>
                            <td class="px-2 py-2 sm:px-4 text-right font-bold text-gray-900">
                                {{ $fmt::moneda($this->saldoTotal) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            @endif
        </div>

        {{-- Reparto de utilidad --}}
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white">
            <div class="border-b border-gray-200 px-4 py-3">
                <p class="text-sm font-semibold text-gray-700">Reparto de utilidad</p>
            </div>
            @if ($this->reparto->isEmpty())
                <p class="px-4 py-6 text-sm text-gray-500">Sin esquema de reparto activo.</p>
            @else
                <table class="min-w-full divide-y divide-gray-200 text-xs sm:text-sm">
                    <caption class="sr-only">Reparto de utilidad por socio</caption>
                    <thead class="bg-gray-50 text-left text-xs font-medium uppercase tracking-wide text-gray-500">
                        <tr>
                            <th scope="col" class="px-2 py-2 sm:px-4">Socio</th>
                            <th scope="col" class="px-2 py-2 sm:px-4 text-right">%</th>
                            <th scope="col" class="px-2 py-2 sm:px-4 text-right">Le corresponde</th>
                            <th scope="col" class="px-2 py-2 sm:px-4 text-right">Entregado</th>
                            <th scope="col" class="px-2 py-2 sm:px-4 text-right">Pendiente</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @foreach ($this->reparto as $socio)
                            <tr wire:key="socio-{{ $socio->persona_id }}">
                                <td class="px-2 py-2 sm:px-4 font-medium text-gray-900">{{ $socio->socio }}</td>
                                <td class="px-2 py-2 sm:px-4 text-right text-gray-700">{{ $fmt::porcentaje($socio->porcentaje) }}</td>
                                <td class="px-2 py-2 sm:px-4 text-right text-gray-700">{{ $fmt::importe($socio->le_corresponde) }}</td>
                                <td class="px-2 py-2 sm:px-4 text-right text-gray-700">{{ $fmt::importe($socio->ya_entregado) }}</td>
                                <td class="px-2 py-2 sm:px-4 text-right font-medium {{ (float)$socio->pendiente > 0 ? 'text-amber-700' : 'text-gray-700' }}">
                                    {{ $fmt::importe($socio->pendiente) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>
    @endif
</div>
