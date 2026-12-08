<div class="mx-auto max-w-5xl space-y-6">
    {{-- Encabezado: folio, situación y acciones --}}
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
            <h1 class="text-xl font-semibold text-gray-900">Factura {{ $resumen->folio }}</h1>
            <p class="text-sm text-gray-700">{{ $resumen->cliente_nombre }} · {{ $resumen->proyecto_nombre }} · {{ $resumen->contrato_concepto }}</p>
            <div class="mt-2 flex flex-wrap items-center gap-2">
                <x-insignia :color="match ($resumen->situacion->value) { 'cobrada' => 'verde', 'parcial' => 'ambar', 'por_cobrar' => 'azul', 'vencida' => 'rojo', default => 'gris' }">{{ $resumen->situacion->label() }}</x-insignia>
                @if ($vencidaParcial)<x-insignia color="rojo">Vencida</x-insignia>@endif
            </div>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('facturas') }}" class="inline-flex min-h-11 items-center justify-center rounded-md border border-gray-300 bg-white px-4 text-sm font-medium text-gray-900 hover:bg-gray-50">Volver al listado</a>
            @if ($puedeEditar)
                <a href="{{ route('facturas.editar', $factura->id) }}" class="inline-flex min-h-11 items-center justify-center rounded-md border border-gray-300 bg-white px-4 text-sm font-medium text-gray-900 hover:bg-gray-50">Editar</a>
            @endif
            @if ($puedeCobrar)
                <a href="{{ route('cobros', ['factura' => $factura->id]) }}" class="inline-flex min-h-11 items-center justify-center rounded-md bg-blue-700 px-4 text-sm font-medium text-white hover:bg-blue-800">Cobrar</a>
            @endif
            @if ($puedeCancelar)
                <button type="button" wire:click="confirmarCancelacion" class="min-h-11 rounded-md border border-red-300 bg-white px-4 text-sm font-medium text-red-700 hover:bg-red-50">Cancelar</button>
            @endif
        </div>
    </div>

    {{-- Datos y totales --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <section aria-labelledby="titulo-datos" class="rounded-xl border border-gray-200 bg-white px-4 py-3 lg:col-span-2">
            <h2 id="titulo-datos" class="text-sm font-medium text-gray-700">Datos</h2>
            <dl class="mt-2 grid grid-cols-1 gap-x-6 gap-y-2 text-sm sm:grid-cols-2">
                <div><dt class="text-gray-600">Folio</dt><dd class="text-gray-900">{{ $resumen->folio }}</dd></div>
                <div><dt class="text-gray-600">UUID</dt><dd class="break-all text-gray-900">{{ $resumen->uuid ?? '—' }}</dd></div>
                <div><dt class="text-gray-600">Tipo</dt><dd class="text-gray-900">{{ $resumen->tipo->label() }}@if ($resumen->numero_estimacion) · núm. {{ $resumen->numero_estimacion }}@endif</dd></div>
                <div><dt class="text-gray-600">Concepto</dt><dd class="text-gray-900">{{ $resumen->concepto }}</dd></div>
                <div><dt class="text-gray-600">Emisión</dt><dd class="text-gray-900">{{ \App\Support\Formato::fecha($resumen->fecha_emision) }}</dd></div>
                <div><dt class="text-gray-600">Vencimiento</dt><dd class="text-gray-900">{{ $resumen->fecha_vencimiento ? \App\Support\Formato::fecha($resumen->fecha_vencimiento) : '—' }}</dd></div>
                <div><dt class="text-gray-600">Método de pago</dt><dd class="text-gray-900">{{ $resumen->metodo_pago?->value ?? '—' }}</dd></div>
                <div><dt class="text-gray-600">Forma de pago</dt><dd class="text-gray-900">{{ $resumen->forma_pago ?? '—' }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-gray-600">Notas</dt><dd class="text-gray-900">{{ $factura->notas ?: '—' }}</dd></div>
            </dl>
        </section>

        <aside aria-labelledby="titulo-totales" class="rounded-xl border border-gray-200 bg-white px-4 py-3">
            <h2 id="titulo-totales" class="text-sm font-medium text-gray-700">Totales</h2>
            <dl class="mt-2 space-y-1 text-sm">
                <div class="flex justify-between gap-3"><dt class="text-gray-600">Importe</dt><dd class="tabular-nums text-gray-900" data-campo="importe">{{ \App\Support\Formato::moneda($resumen->importe) }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-gray-600">Retención ({{ \App\Support\Formato::porcentaje($factura->retencion_pct) }})</dt><dd class="tabular-nums text-gray-900" data-campo="retencion">−{{ \App\Support\Formato::moneda($resumen->retencion) }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-gray-600">Subtotal</dt><dd class="tabular-nums text-gray-900" data-campo="subtotal">{{ \App\Support\Formato::moneda($resumen->subtotal) }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-gray-600">IVA ({{ \App\Support\Formato::porcentaje($factura->iva_pct) }})</dt><dd class="tabular-nums text-gray-900" data-campo="iva">{{ \App\Support\Formato::moneda($resumen->iva) }}</dd></div>
                <div class="flex justify-between gap-3 border-t border-gray-200 pt-1 font-semibold"><dt class="text-gray-900">Total</dt><dd class="tabular-nums text-gray-900" data-campo="total">{{ \App\Support\Formato::moneda($resumen->total) }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-gray-600">Cobrado</dt><dd class="tabular-nums text-gray-900" data-campo="cobrado">{{ \App\Support\Formato::moneda($resumen->cobrado_total) }}</dd></div>
                <div class="flex justify-between gap-3 font-semibold"><dt class="text-gray-900">Saldo</dt><dd class="tabular-nums text-gray-900" data-campo="saldo">{{ \App\Support\Formato::moneda($resumen->saldo) }}</dd></div>
            </dl>
        </aside>
    </div>

    {{-- Cobros --}}
    <section aria-labelledby="titulo-cobros" class="space-y-2">
        <h2 id="titulo-cobros" class="text-lg font-semibold text-gray-900">Cobros</h2>

        @if ($cobros->isEmpty())
            <p class="text-sm text-gray-600">Aún no hay cobros</p>
        @else
            <div class="hidden overflow-x-auto rounded-xl border border-gray-200 bg-white md:block">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-700">
                        <tr>
                            <th scope="col" class="px-4 py-2 font-medium">Fecha</th>
                            <th scope="col" class="px-4 py-2 font-medium">Cuenta</th>
                            <th scope="col" class="px-4 py-2 font-medium">Forma de pago</th>
                            <th scope="col" class="px-4 py-2 font-medium">Referencia</th>
                            <th scope="col" class="px-4 py-2 text-right font-medium">Importe</th>
                            <th scope="col" class="px-4 py-2 text-right font-medium">IVA</th>
                            <th scope="col" class="px-4 py-2 text-right font-medium">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @foreach ($cobros as $cobro)
                            <tr wire:key="cobro-{{ $cobro->id }}">
                                <td class="whitespace-nowrap px-4 py-2 text-gray-700">{{ \App\Support\Formato::fecha($cobro->fecha) }}</td>
                                <td class="px-4 py-2 text-gray-700">{{ $cobro->cuenta_nombre }}</td>
                                <td class="px-4 py-2 text-gray-700">{{ $cobro->forma_pago ?? '—' }}</td>
                                <td class="px-4 py-2 text-gray-700">{{ $cobro->referencia ?? '—' }}</td>
                                <td class="whitespace-nowrap px-4 py-2 text-right tabular-nums text-gray-900">{{ \App\Support\Formato::moneda($cobro->importe) }}</td>
                                <td class="whitespace-nowrap px-4 py-2 text-right tabular-nums text-gray-900">{{ \App\Support\Formato::moneda($cobro->iva) }}</td>
                                <td class="whitespace-nowrap px-4 py-2 text-right tabular-nums text-gray-900">{{ \App\Support\Formato::moneda((string) \App\Support\Dinero::of($cobro->importe)->plus($cobro->iva)) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <ul class="space-y-3 md:hidden" aria-label="Cobros">
                @foreach ($cobros as $cobro)
                    <li wire:key="cobro-tarjeta-{{ $cobro->id }}" class="rounded-xl border border-gray-200 bg-white px-4 py-3 text-sm">
                        <div class="flex items-start justify-between gap-3">
                            <p class="font-semibold text-gray-900">{{ \App\Support\Formato::fecha($cobro->fecha) }}</p>
                            <p class="whitespace-nowrap font-semibold tabular-nums text-gray-900">{{ \App\Support\Formato::moneda((string) \App\Support\Dinero::of($cobro->importe)->plus($cobro->iva)) }}</p>
                        </div>
                        <p class="text-gray-700">{{ $cobro->cuenta_nombre }}@if ($cobro->forma_pago) · forma {{ $cobro->forma_pago }}@endif</p>
                        <p class="text-gray-700">Importe {{ \App\Support\Formato::moneda($cobro->importe) }} · IVA {{ \App\Support\Formato::moneda($cobro->iva) }}</p>
                        @if ($cobro->referencia)<p class="text-gray-700">Ref. {{ $cobro->referencia }}</p>@endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    {{-- Complementos de pago (RN-04) --}}
    <section aria-labelledby="titulo-complementos" class="space-y-2">
        <h2 id="titulo-complementos" class="text-lg font-semibold text-gray-900">Complementos de pago</h2>

        @if (! $esPpd)
            <p class="text-sm text-gray-600">Esta factura no es PPD, así que no lleva Complemento de Pago</p>
        @else
            @if ($sinComplemento > 0)
                <p class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-800" role="status">
                    {{ $sinComplemento === 1 ? '1 cobro está sin Complemento de Pago' : $sinComplemento.' cobros están sin Complemento de Pago' }}
                </p>
            @endif

            @if ($complementos === [])
                <p class="text-sm text-gray-600">Aún no hay complementos registrados</p>
            @else
                <ul class="divide-y divide-gray-200 rounded-md border border-gray-300 bg-white text-sm">
                    @foreach ($complementos as $c)
                        <li class="flex flex-wrap items-center justify-between gap-2 px-4 py-2">
                            <span class="break-all text-gray-900">{{ $c['uuid'] }}</span>
                            <span class="text-gray-700">{{ $c['cobros'] === 1 ? '1 cobro' : $c['cobros'].' cobros' }} · <span class="tabular-nums">{{ \App\Support\Formato::moneda($c['monto']) }}</span></span>
                        </li>
                    @endforeach
                </ul>
            @endif
        @endif
    </section>

    {{-- Adjuntos (RF-34) --}}
    <livewire:adjuntos.adjuntos entidad="factura" :registro-id="$factura->id" :key="'adjuntos-'.$factura->id" />

    <p class="text-sm text-gray-600">El historial de cambios llegará en el hito 3.</p>

    @if ($puedeCancelar)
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
    @endif
</div>
