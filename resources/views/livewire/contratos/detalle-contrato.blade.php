<div class="mx-auto max-w-6xl space-y-6">
    {{-- Encabezado: proyecto, concepto, estatus y acciones --}}
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
            <h1 class="text-xl font-semibold text-gray-900">{{ $contrato->concepto }}</h1>
            <p class="text-sm text-gray-700">{{ $resumen->cliente_nombre }} · {{ $resumen->proyecto_nombre }}@if ($contrato->numero_pedido) · Pedido {{ $contrato->numero_pedido }}@endif</p>
            <div class="mt-2 flex flex-wrap items-center gap-2">
                <x-insignia :color="match ($contrato->estatus->value) { 'vigente' => 'verde', 'terminado' => 'azul', default => 'gris' }">{{ $contrato->estatus->label() }}</x-insignia>
                <x-insignia color="gris">{{ $contrato->tipo->label() }}</x-insignia>
                @if ($contrato->padre)
                    <a href="{{ route('contratos.ver', $contrato->padre->id) }}" class="text-sm text-blue-700 underline">Adenda de {{ $contrato->padre->concepto }}</a>
                @endif
            </div>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('contratos') }}" class="inline-flex min-h-11 items-center justify-center rounded-md border border-gray-300 bg-white px-4 text-sm font-medium text-gray-900 hover:bg-gray-50">Volver a contratos</a>
            @if ($puedeEditar)
                <a href="{{ route('contratos.editar', $contrato->id) }}" class="inline-flex min-h-11 items-center justify-center rounded-md border border-gray-300 bg-white px-4 text-sm font-medium text-gray-900 hover:bg-gray-50">Editar</a>
            @endif
            @if ($puedeAdenda)
                <a href="{{ route('contratos.adenda', $contrato->id) }}" class="inline-flex min-h-11 items-center justify-center rounded-md border border-gray-300 bg-white px-4 text-sm font-medium text-gray-900 hover:bg-gray-50">Nueva adenda</a>
            @endif
            @if ($puedeFacturar)
                <a href="{{ route('facturas.crear', ['contrato' => $contrato->id]) }}" class="inline-flex min-h-11 items-center justify-center rounded-md bg-blue-700 px-4 text-sm font-medium text-white hover:bg-blue-800">Nueva factura</a>
            @endif
        </div>
    </div>

    {{-- Los siete indicadores (sin IVA, RN-08) --}}
    <dl class="grid grid-cols-2 gap-3 md:grid-cols-4 lg:grid-cols-7" aria-label="Indicadores del contrato, sin IVA">
        @foreach (['contratado' => 'Contratado', 'ajustes' => 'Ajustes', 'neto' => 'Neto', 'facturado' => 'Facturado', 'por_facturar' => 'Por facturar', 'cobrado' => 'Cobrado', 'por_cobrar' => 'Por cobrar'] as $campo => $etiqueta)
            <div class="rounded-xl border border-gray-200 bg-white px-3 py-2">
                <dt class="text-xs text-gray-600">{{ $etiqueta }}</dt>
                <dd class="text-base font-semibold tabular-nums text-gray-900" data-campo="{{ $campo }}">{{ \App\Support\Formato::moneda($resumen->{$campo}) }}</dd>
            </div>
        @endforeach
    </dl>

    @if ($contrato->notas)
        <p class="text-sm text-gray-700">{{ $contrato->notas }}</p>
    @endif

    {{-- Pestañas --}}
    <div role="tablist" aria-label="Secciones del contrato" class="flex flex-wrap gap-1 border-b border-gray-200">
        @foreach ($pestanas as $clave => $etiqueta)
            <button type="button" role="tab" id="pestana-{{ $clave }}" aria-controls="panel-{{ $clave }}"
                    aria-selected="{{ $pestana === $clave ? 'true' : 'false' }}" wire:click="elegirPestana('{{ $clave }}')"
                    @class(['min-h-11 rounded-t-md border-b-2 px-4 text-sm font-medium', 'border-blue-700 text-blue-700' => $pestana === $clave, 'border-transparent text-gray-700 hover:text-gray-900' => $pestana !== $clave])>
                {{ $etiqueta }}@if (isset($conteos[$clave])) ({{ $conteos[$clave] }})@endif
            </button>
        @endforeach
    </div>

    <div role="tabpanel" id="panel-{{ $pestana }}" aria-labelledby="pestana-{{ $pestana }}">
        @if ($pestana === 'facturas')
            @if ($facturas->isEmpty())
                <p class="text-sm text-gray-600">Este contrato aún no tiene facturas</p>
            @else
                <div class="hidden overflow-x-auto rounded-lg border border-gray-200 bg-white md:block">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <caption class="sr-only">Facturas del contrato</caption>
                        <thead class="bg-gray-50 text-left text-gray-600">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-medium">Folio</th>
                                <th scope="col" class="px-4 py-3 font-medium">Emisión</th>
                                <th scope="col" class="px-4 py-3 font-medium">Concepto</th>
                                <th scope="col" class="px-4 py-3 text-right font-medium">Subtotal</th>
                                <th scope="col" class="px-4 py-3 text-right font-medium">Total</th>
                                <th scope="col" class="px-4 py-3 text-right font-medium">Saldo</th>
                                <th scope="col" class="px-4 py-3 font-medium">Situación</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @foreach ($facturas as $f)
                                <tr wire:key="factura-{{ $f->id }}">
                                    <td class="whitespace-nowrap px-4 py-3 font-medium"><a href="{{ route('facturas.ver', $f->id) }}" class="text-blue-700 underline">{{ $f->folio }}</a></td>
                                    <td class="whitespace-nowrap px-4 py-3 text-gray-700">{{ \App\Support\Formato::fecha($f->fecha_emision) }}</td>
                                    <td class="px-4 py-3 text-gray-700">{{ $f->concepto }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-gray-900">{{ \App\Support\Formato::moneda($f->subtotal) }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-gray-900">{{ \App\Support\Formato::moneda($f->total) }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-gray-900">{{ \App\Support\Formato::moneda($f->saldo) }}</td>
                                    <td class="whitespace-nowrap px-4 py-3"><x-insignia :color="match ($f->situacion->value) { 'cobrada' => 'verde', 'parcial' => 'ambar', 'por_cobrar' => 'azul', 'vencida' => 'rojo', default => 'gris' }">{{ $f->situacion->label() }}</x-insignia></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <ul class="space-y-3 md:hidden" aria-label="Facturas del contrato">
                    @foreach ($facturas as $f)
                        <li wire:key="tarjeta-factura-{{ $f->id }}" class="rounded-xl border border-gray-200 bg-white px-4 py-3">
                            <div class="flex items-start justify-between gap-3">
                                <p class="font-semibold"><a href="{{ route('facturas.ver', $f->id) }}" class="inline-flex min-h-11 items-center text-blue-700 underline">{{ $f->folio }}</a></p>
                                <x-insignia :color="match ($f->situacion->value) { 'cobrada' => 'verde', 'parcial' => 'ambar', 'por_cobrar' => 'azul', 'vencida' => 'rojo', default => 'gris' }">{{ $f->situacion->label() }}</x-insignia>
                            </div>
                            <p class="text-sm text-gray-700">{{ \App\Support\Formato::fecha($f->fecha_emision) }} · {{ $f->concepto }}</p>
                            <p class="text-sm text-gray-700">Total {{ \App\Support\Formato::moneda($f->total) }} · Saldo {{ \App\Support\Formato::moneda($f->saldo) }}</p>
                        </li>
                    @endforeach
                </ul>
            @endif
        @elseif ($pestana === 'ajustes')
            @if ($puedeCrearAjuste)
                <div class="mb-3 flex justify-end">
                    <button type="button" wire:click="abrirAjuste"
                            class="min-h-11 rounded-lg bg-blue-700 px-4 text-sm font-medium text-white hover:bg-blue-800">Nuevo ajuste</button>
                </div>
            @endif

            @if ($ajustes->isEmpty())
                <p class="text-sm text-gray-600">Este contrato no tiene ajustes</p>
            @else
                <ul class="divide-y divide-gray-200 rounded-md border border-gray-300 bg-white text-sm" aria-label="Ajustes del contrato">
                    @foreach ($ajustes as $a)
                        <li wire:key="ajuste-{{ $a->id }}" class="flex flex-wrap items-center justify-between gap-2 px-4 py-2">
                            <span class="text-gray-900"><x-insignia color="gris">{{ $a->tipo->label() }}</x-insignia> {{ $a->concepto ?? '' }}</span>
                            <span class="flex flex-wrap items-center gap-2 text-gray-700">
                                <span>{{ $a->fecha ? \App\Support\Formato::fecha($a->fecha) : 'Sin fecha' }} · <span class="tabular-nums font-medium text-gray-900">{{ \App\Support\Formato::moneda($a->importe) }}</span></span>
                                @if ($puedeEditarAjuste)
                                    <button type="button" wire:click="abrirAjuste({{ $a->id }})"
                                            class="min-h-11 rounded-md border border-gray-300 bg-white px-3 text-sm font-medium text-gray-900 hover:bg-gray-50">Editar</button>
                                @endif
                                @if ($puedeBorrarAjuste)
                                    <button type="button" wire:click="confirmarBorradoAjuste({{ $a->id }})"
                                            class="min-h-11 rounded-md border border-red-300 bg-white px-3 text-sm font-medium text-red-700 hover:bg-red-50">Eliminar</button>
                                @endif
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        @elseif ($pestana === 'adendas')
            @if ($adendas->isEmpty())
                <p class="text-sm text-gray-600">Este contrato no tiene adendas</p>
            @else
                <ul class="divide-y divide-gray-200 rounded-md border border-gray-300 bg-white text-sm" aria-label="Adendas del contrato">
                    @foreach ($adendas as $ad)
                        <li wire:key="adenda-{{ $ad->contrato_id }}" class="flex flex-wrap items-center justify-between gap-2 px-4 py-3">
                            <a href="{{ route('contratos.ver', $ad->contrato_id) }}" class="font-medium text-blue-700 underline">{{ $ad->concepto }}@if ($ad->numero_pedido) · {{ $ad->numero_pedido }}@endif</a>
                            <span class="text-gray-700">Neto <span class="tabular-nums text-gray-900">{{ \App\Support\Formato::moneda($ad->neto) }}</span> · Facturado <span class="tabular-nums text-gray-900">{{ \App\Support\Formato::moneda($ad->facturado) }}</span></span>
                        </li>
                    @endforeach
                </ul>
            @endif
        @else
            <livewire:adjuntos.adjuntos entidad="contrato" :registro-id="$contrato->id" :key="'adjuntos-contrato-'.$contrato->id" />
        @endif
    </div>

    @if ($puedeCrearAjuste || $puedeEditarAjuste)
        <x-modal nombre="ajuste" :titulo="$ajusteId ? 'Editar ajuste' : 'Nuevo ajuste'" :descartar="true" ancho="md">
            <x-formulario id="f-ajuste" wire:submit="guardarAjuste" :error-regla="$errorRegla">
                <div>
                    <x-etiqueta para="tipoAjuste" obligatorio>Tipo</x-etiqueta>
                    <select id="tipoAjuste" wire:model="tipoAjuste" aria-required="true"
                            @error('tipoAjuste') aria-invalid="true" aria-describedby="tipoAjuste-error" @enderror
                            class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                        @foreach ($tiposAjuste as $tipo)
                            <option value="{{ $tipo->value }}">{{ $tipo->label() }}</option>
                        @endforeach
                    </select>
                    <x-error-campo para="tipoAjuste" />
                </div>
                <div>
                    <x-etiqueta para="conceptoAjuste" :obligatorio="false">Concepto</x-etiqueta>
                    <input id="conceptoAjuste" type="text" wire:model="conceptoAjuste" maxlength="200" autocomplete="off"
                           @error('conceptoAjuste') aria-invalid="true" aria-describedby="conceptoAjuste-error" @enderror
                           class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                    <x-error-campo para="conceptoAjuste" />
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <x-etiqueta para="importeAjuste" obligatorio>Importe (resta del contrato)</x-etiqueta>
                        <input id="importeAjuste" type="text" inputmode="decimal" wire:model="importeAjuste" autocomplete="off" aria-required="true"
                               @error('importeAjuste') aria-invalid="true" aria-describedby="importeAjuste-error" @enderror
                               class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base tabular-nums shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                        <x-error-campo para="importeAjuste" />
                    </div>
                    <div>
                        <x-etiqueta para="fechaAjuste" :obligatorio="false">Fecha</x-etiqueta>
                        <input id="fechaAjuste" type="date" wire:model="fechaAjuste"
                               @error('fechaAjuste') aria-invalid="true" aria-describedby="fechaAjuste-error" @enderror
                               class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                        <x-error-campo para="fechaAjuste" />
                    </div>
                </div>
            </x-formulario>

            <x-slot:pie>
                <button type="button" x-on:click="cerrar()"
                        class="min-h-11 rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-900 hover:bg-gray-50">Cancelar</button>
                <x-formulario.pie formulario="f-ajuste" />
            </x-slot:pie>
        </x-modal>
    @endif

    @if ($puedeBorrarAjuste)
        <x-confirmar-borrado nombre="borrar-ajuste" registro="ajuste" wire:click="borrarAjuste">{{ $resumenPorBorrar }}</x-confirmar-borrado>
    @endif
</div>
