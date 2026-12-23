<div>
    {{-- Encabezado de la cuenta --}}
    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-900">{{ $cuenta->nombre }}</h2>
            <p class="mt-1 text-sm text-gray-600">
                {{ $cuenta->tipo->label() }}
                · Saldo actual:
                <span @class(['font-semibold tabular-nums', 'text-red-700' => \App\Support\Dinero::of($saldoActual)->isLessThan(\App\Support\Dinero::of('0')), 'text-gray-900' => !\App\Support\Dinero::of($saldoActual)->isLessThan(\App\Support\Dinero::of('0'))])>
                    {{ \App\Support\Formato::moneda($saldoActual) }}
                </span>
            </p>
        </div>
        <a href="{{ route('cuentas') }}" class="inline-flex min-h-11 items-center rounded-lg border border-gray-300 bg-white px-4 text-sm font-medium text-gray-700 hover:bg-gray-50">
            ← Cuentas
        </a>
    </div>

    {{-- Filtros de fecha y exportación --}}
    <div class="mb-4 flex flex-wrap items-end gap-3">
        <div>
            <label for="f-desde" class="block text-sm font-medium text-gray-700">Desde</label>
            <input id="f-desde" type="date" wire:model.live="desde"
                   class="mt-1 block min-h-11 rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
        </div>
        <div>
            <label for="f-hasta" class="block text-sm font-medium text-gray-700">Hasta</label>
            <input id="f-hasta" type="date" wire:model.live="hasta"
                   class="mt-1 block min-h-11 rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
        </div>
        <x-listado.exportar class="ml-auto" />
    </div>

    @if ($totalMovimientos === 0)
        <p class="mt-6 text-center text-sm text-gray-500">No hay movimientos{{ $desde || $hasta ? ' en el periodo indicado' : '' }}.</p>
    @elseif ($limiteAlcanzado)
        <div class="mt-4 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Hay más de {{ number_format(\App\Livewire\Dinero\EstadoCuenta::LIMITE_DISPLAY) }} movimientos con estos filtros.
            Filtra por fechas para ver el saldo acumulado por fila; usa «Exportar» para descargar todos.
        </div>
    @else
        {{-- Escritorio: tabla --}}
        <div class="mt-3 hidden overflow-x-auto rounded-lg border border-gray-200 bg-white md:block">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <caption class="sr-only">Estado de cuenta — {{ $cuenta->nombre }}</caption>
                <thead class="bg-gray-50 text-left text-gray-600">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-medium">Fecha</th>
                        <th scope="col" class="px-4 py-3 font-medium">Tipo</th>
                        <th scope="col" class="px-4 py-3 font-medium">Concepto</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Entrada</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Salida</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Saldo acumulado</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    {{-- Fila de saldo anterior (RN-14) --}}
                    <tr class="bg-gray-50 font-medium text-gray-700">
                        <td class="px-4 py-2" colspan="5">Saldo anterior</td>
                        <td class="whitespace-nowrap px-4 py-2 text-right tabular-nums">{{ \App\Support\Formato::moneda($saldoAnterior) }}</td>
                    </tr>
                    @foreach ($filas as $f)
                        <tr>
                            <td class="whitespace-nowrap px-4 py-3 text-gray-700">{{ \App\Support\Formato::fecha($f['fecha']) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-gray-600">{{ $f['tipo']->label() }}</td>
                            <td class="px-4 py-3 text-gray-900">{{ $f['concepto'] }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-gray-900">
                                @if ($f['entrada'] !== '0.00') {{ \App\Support\Formato::importe($f['entrada']) }} @else <span class="text-gray-400">—</span> @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-gray-900">
                                @if ($f['salida'] !== '0.00') {{ \App\Support\Formato::importe($f['salida']) }} @else <span class="text-gray-400">—</span> @endif
                            </td>
                            <td @class(['whitespace-nowrap px-4 py-3 text-right tabular-nums font-medium', 'text-red-700' => \App\Support\Dinero::of($f['saldo_acumulado'])->isLessThan(\App\Support\Dinero::of('0')), 'text-gray-900' => !\App\Support\Dinero::of($f['saldo_acumulado'])->isLessThan(\App\Support\Dinero::of('0'))])>
                                {{ \App\Support\Formato::moneda($f['saldo_acumulado']) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Móvil: tarjetas --}}
        <ul class="mt-3 space-y-3 md:hidden" aria-label="Movimientos de {{ $cuenta->nombre }}">
            <li class="rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm font-medium text-gray-700">
                <div class="flex items-center justify-between">
                    <span>Saldo anterior</span>
                    <span class="tabular-nums">{{ \App\Support\Formato::moneda($saldoAnterior) }}</span>
                </div>
            </li>
            @foreach ($filas as $f)
                <li class="rounded-xl border border-gray-200 bg-white px-4 py-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-medium text-gray-900">{{ $f['concepto'] }}</p>
                            <p class="text-sm text-gray-600">{{ $f['tipo']->label() }} · {{ \App\Support\Formato::fecha($f['fecha']) }}</p>
                        </div>
                        <div class="shrink-0 text-right text-sm tabular-nums">
                            @if ($f['entrada'] !== '0.00')
                                <p class="text-gray-900">+{{ \App\Support\Formato::importe($f['entrada']) }}</p>
                            @else
                                <p class="text-gray-900">−{{ \App\Support\Formato::importe($f['salida']) }}</p>
                            @endif
                            <p @class(['font-medium', 'text-red-700' => \App\Support\Dinero::of($f['saldo_acumulado'])->isLessThan(\App\Support\Dinero::of('0')), 'text-gray-700' => !\App\Support\Dinero::of($f['saldo_acumulado'])->isLessThan(\App\Support\Dinero::of('0'))])>
                                {{ \App\Support\Formato::moneda($f['saldo_acumulado']) }}
                            </p>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>

        <p class="mt-3 text-sm text-gray-600">{{ $totalMovimientos === 1 ? '1 movimiento' : number_format($totalMovimientos).' movimientos' }}</p>
    @endif
</div>
