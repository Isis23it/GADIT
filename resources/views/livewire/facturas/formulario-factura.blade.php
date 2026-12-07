<div class="mx-auto max-w-5xl">
    <p class="mb-4 text-sm text-gray-600">Los campos con <span class="text-red-600" aria-hidden="true">*</span><span class="sr-only">asterisco</span> son obligatorios.</p>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Panel en vivo (RN-02): arriba en móvil, a la derecha desde escritorio --}}
        <aside class="lg:order-2 lg:col-span-1" aria-labelledby="titulo-desglose">
            <div class="rounded-xl border border-gray-200 bg-white px-4 py-3 lg:sticky lg:top-4">
                <h2 id="titulo-desglose" class="text-sm font-medium text-gray-700">Desglose de la factura</h2>
                <dl class="mt-2 space-y-1 text-sm" aria-live="polite">
                    <div class="flex justify-between gap-3"><dt class="text-gray-600">Importe</dt><dd class="tabular-nums text-gray-900">{{ $desglose !== null ? \App\Support\Formato::moneda($importe === null ? '0' : (string) \App\Support\Dinero::of($importe)) : '—' }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-gray-600">Retención</dt><dd class="tabular-nums text-gray-900" data-campo="retencion">{{ $desglose !== null ? '−'.\App\Support\Formato::moneda((string) $desglose['retencion']) : '—' }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-gray-600">Subtotal</dt><dd class="tabular-nums text-gray-900" data-campo="subtotal">{{ $desglose !== null ? \App\Support\Formato::moneda((string) $desglose['subtotal']) : '—' }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-gray-600">IVA</dt><dd class="tabular-nums text-gray-900" data-campo="iva">{{ $desglose !== null ? \App\Support\Formato::moneda((string) $desglose['iva']) : '—' }}</dd></div>
                    <div class="flex justify-between gap-3 border-t border-gray-200 pt-1 font-semibold"><dt class="text-gray-900">Total</dt><dd class="tabular-nums text-gray-900" data-campo="total">{{ $desglose !== null ? \App\Support\Formato::moneda((string) $desglose['total']) : '—' }}</dd></div>
                </dl>
                @if ($porFacturar !== null)
                    <p class="mt-3 text-xs text-gray-600">Por facturar del contrato: <span class="tabular-nums">{{ \App\Support\Formato::moneda($porFacturar) }}</span></p>
                @endif
                @if ($excesoVivo !== null)
                    <p class="mt-2 text-sm text-amber-800" role="status">Esta factura excede el contrato neto en {{ \App\Support\Formato::moneda($excesoVivo) }}. Al guardar se te pedirá confirmar.</p>
                @endif
            </div>
        </aside>

        <div class="lg:order-1 lg:col-span-2">
            <x-formulario id="f-factura" wire:submit="guardar" :error-regla="$errorRegla">
            <div>
                <x-etiqueta para="contratoId" obligatorio>Contrato</x-etiqueta>
                <select id="contratoId" wire:model.live="contratoId" aria-required="true" @disabled($bloqueados) @error('contratoId') aria-invalid="true" aria-describedby="contratoId-error" @enderror class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                    <option value="">Elige un contrato</option>
                    @foreach ($contratos as $id => $nombre)
                        <option value="{{ $id }}">{{ $nombre }}</option>
                    @endforeach
                </select>
                <x-error-campo para="contratoId" />
            </div>
            @if ($bloqueados)
                <p class="text-sm text-gray-600" role="status">Esta factura ya tiene cobros: el contrato, el importe y la retención no se pueden cambiar.</p>
            @endif

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <x-etiqueta para="folio" obligatorio>Folio</x-etiqueta>
                <input id="folio" type="text" wire:model="folio" maxlength="30" autocomplete="off" aria-required="true" @error('folio') aria-invalid="true" aria-describedby="folio-error" @enderror class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                <x-error-campo para="folio" />
            </div>
            <div>
                <x-etiqueta para="fechaEmision" obligatorio>Fecha de emisión</x-etiqueta>
                <input id="fechaEmision" type="date" wire:model="fechaEmision" aria-required="true" @error('fechaEmision') aria-invalid="true" aria-describedby="fechaEmision-error" @enderror class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                <x-error-campo para="fechaEmision" />
            </div>
            </div>

            <div>
                <x-etiqueta para="uuid" :obligatorio="! $editando">UUID del CFDI</x-etiqueta>
                <input id="uuid" type="text" wire:model="uuid" maxlength="36" autocomplete="off" @unless ($editando) aria-required="true" @endunless @error('uuid') aria-invalid="true" aria-describedby="uuid-error" @enderror class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                <x-error-campo para="uuid" />
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <x-etiqueta para="importe" obligatorio>Importe (antes de retención e IVA)</x-etiqueta>
                    <div class="mt-1 flex min-h-11 items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-3 shadow-sm focus-within:border-blue-700 focus-within:ring-2 focus-within:ring-blue-700">
                        <span class="text-gray-600" aria-hidden="true">$</span>
                        <input id="importe" type="text" inputmode="decimal" wire:model.live.debounce.300ms="importe" placeholder="0.00" autocomplete="off" aria-required="true" @disabled($bloqueados)
                               @error('importe') aria-invalid="true" aria-describedby="importe-error" @enderror
                               class="min-w-0 flex-1 border-0 bg-transparent p-0 text-right text-base focus:ring-0 sm:text-sm">
                    </div>
                    <x-error-campo para="importe" />
                </div>
                <div>
                    <x-etiqueta para="retencionPct" :obligatorio="false">Retención (%)</x-etiqueta>
                    <input id="retencionPct" type="text" inputmode="decimal" wire:model.live.debounce.300ms="retencionPct" autocomplete="off" @disabled($bloqueados) @error('retencionPct') aria-invalid="true" aria-describedby="retencionPct-error" @enderror class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                    <x-error-campo para="retencionPct" />
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <x-etiqueta para="metodoPago" obligatorio>Método de pago</x-etiqueta>
                    <select id="metodoPago" wire:model.live="metodoPago" aria-required="true" @error('metodoPago') aria-invalid="true" aria-describedby="metodoPago-error" @enderror class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                        @if ($editando)<option value="">Sin método</option>@endif
                        @foreach (\App\Enums\MetodoPago::cases() as $metodo)
                            <option value="{{ $metodo->value }}">{{ $metodo->value }} · {{ $metodo->label() }}</option>
                        @endforeach
                    </select>
                    <x-error-campo para="metodoPago" />
                </div>
                <div>
                    <x-etiqueta para="formaPago" :obligatorio="$metodoPago === 'PUE'">Forma de pago</x-etiqueta>
                    @if ($metodoPago === 'PPD')
                        <input id="formaPago" type="text" value="99 · Por definir" disabled class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm bg-gray-100 text-gray-700">
                        <p class="mt-1 text-xs text-gray-600">Con PPD la forma de pago es siempre 99.</p>
                    @else
                        <select id="formaPago" wire:model="formaPago" @if ($metodoPago === 'PUE') aria-required="true" @endif @error('formaPago') aria-invalid="true" aria-describedby="formaPago-error" @enderror class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                            @foreach ($formasPago as $clave => $nombre)
                                <option value="{{ $clave }}">{{ $clave }} · {{ $nombre }}</option>
                            @endforeach
                        </select>
                    @endif
                    <x-error-campo para="formaPago" />
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <x-etiqueta para="tipo" obligatorio>Tipo</x-etiqueta>
                    <select id="tipo" wire:model.live="tipo" aria-required="true" @error('tipo') aria-invalid="true" aria-describedby="tipo-error" @enderror class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                        @foreach ($tipos as $opcion)
                            <option value="{{ $opcion->value }}">{{ $opcion->label() }}</option>
                        @endforeach
                    </select>
                    <x-error-campo para="tipo" />
                </div>
                @if ($tipo === 'estimacion')
                    <div>
                        <x-etiqueta para="numeroEstimacion" :obligatorio="false">Número de estimación</x-etiqueta>
                        <input id="numeroEstimacion" type="text" inputmode="numeric" wire:model="numeroEstimacion" maxlength="2" autocomplete="off" @error('numeroEstimacion') aria-invalid="true" aria-describedby="numeroEstimacion-error" @enderror class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                        <x-error-campo para="numeroEstimacion" />
                    </div>
                @endif
            </div>

            <div>
                <x-etiqueta para="concepto" obligatorio>Concepto</x-etiqueta>
                <input id="concepto" type="text" wire:model="concepto" maxlength="200" autocomplete="off" aria-required="true" @error('concepto') aria-invalid="true" aria-describedby="concepto-error" @enderror class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                <x-error-campo para="concepto" />
            </div>
            <div>
                <x-etiqueta para="fechaVencimiento" :obligatorio="false">Fecha de vencimiento</x-etiqueta>
                <input id="fechaVencimiento" type="date" wire:model="fechaVencimiento" @error('fechaVencimiento') aria-invalid="true" aria-describedby="fechaVencimiento-error" @enderror class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                <x-error-campo para="fechaVencimiento" />
            </div>
            <div>
                <x-etiqueta para="notas" :obligatorio="false">Notas</x-etiqueta>
                <textarea id="notas" wire:model="notas" rows="2" maxlength="255" class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm"></textarea>
                <x-error-campo para="notas" />
            </div>

            @if ($excesoPendiente !== null)
                <div role="alert" class="rounded-md border border-amber-800/30 bg-amber-100 px-4 py-3 text-sm text-amber-900">
                    Lo facturado excede el contrato neto en {{ \App\Support\Formato::moneda($excesoPendiente) }}. ¿Continuar?
                    <div class="mt-2 flex gap-2">
                        <button type="button" wire:click="guardarConExceso" class="min-h-11 rounded-md bg-blue-700 px-4 py-2 text-sm font-medium text-white hover:bg-blue-800">Continuar y guardar</button>
                        <button type="button" wire:click="volverDelExceso" class="min-h-11 rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-900 hover:bg-gray-50">Volver</button>
                    </div>
                </div>
            @endif

            <div class="flex flex-col gap-2 sm:flex-row">
                <x-formulario.pie :otro="! $editando" />
            </div>
            </x-formulario>
        </div>
    </div>
</div>
