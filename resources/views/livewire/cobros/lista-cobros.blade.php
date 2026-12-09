<div>
    <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
        <x-listado.exportar />
        @if ($puedeCrear)
            <x-boton-accion wire:click="abrir">Nuevo cobro</x-boton-accion>
        @endif
    </div>

    @error('exportar')
        <p class="mb-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">{{ $message }}</p>
    @enderror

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
                        @if ($puedeEditar || $puedeBorrar)
                            <th scope="col" class="px-4 py-3"><span class="sr-only">Acciones</span></th>
                        @endif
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
                            @if ($puedeEditar || $puedeBorrar)
                                <td class="whitespace-nowrap px-4 py-1 text-right">
                                    @if ($puedeEditar)
                                        <button type="button" wire:click="abrir({{ $c->id }})"
                                                class="min-h-11 rounded-md border border-gray-300 bg-white px-3 text-sm font-medium text-gray-900 hover:bg-gray-50">Editar</button>
                                    @endif
                                    @if ($puedeBorrar)
                                        <button type="button" wire:click="confirmarBorrado({{ $c->id }})"
                                                class="min-h-11 rounded-md border border-red-300 bg-white px-3 text-sm font-medium text-red-700 hover:bg-red-50">Eliminar</button>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-gray-50 font-medium text-gray-900">
                    <tr>
                        <th scope="row" colspan="4" class="px-4 py-3 text-left">Suma de lo filtrado</th>
                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums" data-suma="importe">{{ \App\Support\Formato::moneda($sumas['importe']) }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums" data-suma="iva">{{ \App\Support\Formato::moneda($sumas['iva']) }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums" data-suma="total">{{ \App\Support\Formato::moneda($sumas['total']) }}</td>
                        <td colspan="{{ $puedeEditar || $puedeBorrar ? 4 : 3 }}"></td>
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
                    @if ($puedeEditar || $puedeBorrar)
                        <div class="mt-3 flex gap-2">
                            @if ($puedeEditar)
                                <button type="button" wire:click="abrir({{ $c->id }})"
                                        class="min-h-11 flex-1 rounded-md border border-gray-300 bg-white px-3 text-sm font-medium text-gray-900 hover:bg-gray-50">Editar</button>
                            @endif
                            @if ($puedeBorrar)
                                <button type="button" wire:click="confirmarBorrado({{ $c->id }})"
                                        class="min-h-11 flex-1 rounded-md border border-red-300 bg-white px-3 text-sm font-medium text-red-700 hover:bg-red-50">Eliminar</button>
                            @endif
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>

        <x-listado.paginacion :paginador="$cobros" />
    @endif

    @if ($puedeCrear || $puedeEditar)
        <x-modal nombre="cobro" :titulo="$cobroId ? 'Editar cobro' : 'Nuevo cobro'" :descartar="true" ancho="lg">
            <x-formulario id="f-cobro" wire:submit="guardar" :error-regla="$errorRegla">
                <div>
                    <x-etiqueta para="facturaId" obligatorio>Factura</x-etiqueta>
                    <select id="facturaId" wire:model.live="facturaId" aria-required="true" @disabled($cobroId !== null)
                            @error('facturaId') aria-invalid="true" aria-describedby="facturaId-error" @enderror
                            class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                        <option value="">Elige una factura</option>
                        @foreach ($facturasOpciones as $id => $etiqueta)
                            <option value="{{ $id }}">{{ $etiqueta }}</option>
                        @endforeach
                    </select>
                    <x-error-campo para="facturaId" />
                    @if ($resumenFactura)
                        <p class="mt-1 text-sm text-gray-700" data-campo="saldo-factura">Saldo pendiente sin IVA: {{ \App\Support\Formato::moneda((string) \App\Support\Dinero::of((string) $resumenFactura->subtotal)->minus((string) $resumenFactura->cobrado_sin_iva)->round()) }} · Total pendiente: {{ \App\Support\Formato::moneda($resumenFactura->saldo) }}</p>
                    @endif
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <x-etiqueta para="fecha" obligatorio>Fecha</x-etiqueta>
                        <input id="fecha" type="date" wire:model="fecha" aria-required="true"
                               @error('fecha') aria-invalid="true" aria-describedby="fecha-error" @enderror
                               class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                        <x-error-campo para="fecha" />
                    </div>
                    <div>
                        <x-etiqueta para="cuentaId" obligatorio>Cuenta</x-etiqueta>
                        <select id="cuentaId" wire:model="cuentaId" aria-required="true"
                                @error('cuentaId') aria-invalid="true" aria-describedby="cuentaId-error" @enderror
                                class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                            <option value="">Elige una cuenta</option>
                            @foreach ($cuentasActivas as $id => $nombre)
                                <option value="{{ $id }}">{{ $nombre }}</option>
                            @endforeach
                        </select>
                        <x-error-campo para="cuentaId" />
                    </div>
                    <div>
                        <x-etiqueta para="importe" obligatorio>Importe (sin IVA)</x-etiqueta>
                        <input id="importe" type="text" inputmode="decimal" wire:model.blur="importe" autocomplete="off" aria-required="true"
                               @error('importe') aria-invalid="true" aria-describedby="importe-error" @enderror
                               class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base tabular-nums shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                        <x-error-campo para="importe" />
                    </div>
                    <div>
                        <x-etiqueta para="iva" :obligatorio="false">IVA</x-etiqueta>
                        <input id="iva" type="text" inputmode="decimal" wire:model="iva" autocomplete="off"
                               @error('iva') aria-invalid="true" aria-describedby="iva-error" @enderror
                               class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base tabular-nums shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                        <x-error-campo para="iva" />
                    </div>
                    <div>
                        <x-etiqueta para="formaPago" obligatorio>Forma de pago</x-etiqueta>
                        <select id="formaPago" wire:model="formaPago" aria-required="true"
                                @error('formaPago') aria-invalid="true" aria-describedby="formaPago-error" @enderror
                                class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                            @foreach ($formasPago as $codigo => $nombre)
                                <option value="{{ $codigo }}">{{ $codigo }} · {{ $nombre }}</option>
                            @endforeach
                        </select>
                        <x-error-campo para="formaPago" />
                    </div>
                    <div>
                        <x-etiqueta para="referencia" :obligatorio="false">Referencia</x-etiqueta>
                        <input id="referencia" type="text" wire:model="referencia" maxlength="80" autocomplete="off"
                               @error('referencia') aria-invalid="true" aria-describedby="referencia-error" @enderror
                               class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                        <x-error-campo para="referencia" />
                    </div>
                </div>
                <div>
                    <x-etiqueta para="complementoUuid" :obligatorio="false">UUID del complemento de pago</x-etiqueta>
                    <input id="complementoUuid" type="text" wire:model="complementoUuid" maxlength="36" autocomplete="off"
                           @error('complementoUuid') aria-invalid="true" aria-describedby="complementoUuid-error" @enderror
                           class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                    <x-error-campo para="complementoUuid" />
                    @if ($resumenFactura && $resumenFactura->metodo_pago?->value === 'PPD')
                        <p class="mt-1 text-sm text-amber-800" data-campo="aviso-ppd">La factura es PPD: cada cobro debe llevar su Complemento de Pago. Si aún no lo tienes, puedes guardar y registrarlo después en Complementos pendientes.</p>
                    @endif
                </div>
                <div>
                    <x-etiqueta para="notas" :obligatorio="false">Notas</x-etiqueta>
                    <textarea id="notas" rows="2" wire:model="notas" maxlength="255"
                              @error('notas') aria-invalid="true" aria-describedby="notas-error" @enderror
                              class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm"></textarea>
                    <x-error-campo para="notas" />
                </div>
            </x-formulario>

            <x-slot:pie>
                <button type="button" x-on:click="cerrar()"
                        class="min-h-11 rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-900 hover:bg-gray-50">Cancelar</button>
                <x-formulario.pie formulario="f-cobro" />
            </x-slot:pie>
        </x-modal>
    @endif

    @if ($puedeBorrar)
        <x-confirmar-borrado nombre="borrar-cobro" registro="cobro" wire:click="borrar">{{ $resumenPorBorrar }}</x-confirmar-borrado>
    @endif

    @if ($abrirAlCargar)
        <div x-data x-init="$nextTick(() => $dispatch('abrir-modal', { nombre: 'cobro' }))"></div>
    @endif
</div>
