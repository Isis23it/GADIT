<div>
    @can('create', \App\Models\Cuenta::class)
        <div class="mb-3 flex justify-end">
            <x-boton-accion wire:click="abrir">Nueva cuenta</x-boton-accion>
        </div>
    @endcan

    <x-listado.barra etiqueta="Buscar cuentas" :tamanos="$this->tamanosPagina()"
                     :ordenes="['nombre' => 'Nombre', 'tipo' => 'Tipo', 'estado' => 'Estado']"
                     :orden-activo="$ordenActivo" :direccion="$direccion">
        <div>
            <label for="filtro-tipo" class="block text-sm font-medium text-gray-700">Tipo</label>
            <select id="filtro-tipo" wire:model.live="filtros.tipo"
                    class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                <option value="">Todos</option>
                @foreach ($tipos as $t)
                    <option value="{{ $t->value }}">{{ $t->label() }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="filtro-estado" class="block text-sm font-medium text-gray-700">Estado</label>
            <select id="filtro-estado" wire:model.live="filtros.estado"
                    class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                <option value="">Todos</option>
                <option value="activa">Activa</option>
                <option value="inactiva">Inactiva</option>
            </select>
        </div>
    </x-listado.barra>

    <x-listado.fichas :fichas="$fichas" />

    <x-listado.resumen :total="$cuentas->total()" class="mt-3" />

    @if ($cuentas->total() === 0)
        <x-listado.vacio plural="cuentas" :filtrado="$hayFiltros" />
    @else
        {{-- Escritorio y tableta: tabla (RF-81) --}}
        <div class="mt-3 hidden overflow-x-auto rounded-lg border border-gray-200 bg-white md:block lg:overflow-visible">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <caption class="sr-only">Lista de cuentas</caption>
                <thead class="bg-gray-50 text-left text-gray-600 lg:sticky lg:top-0">
                    <tr>
                        <x-listado.encabezado columna="nombre" :orden="$ordenActivo" :direccion="$direccion">Nombre</x-listado.encabezado>
                        <x-listado.encabezado columna="tipo" :orden="$ordenActivo" :direccion="$direccion">Tipo</x-listado.encabezado>
                        <th scope="col" class="px-4 py-3 font-medium">Custodio</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Saldo actual</th>
                        <x-listado.encabezado columna="estado" :orden="$ordenActivo" :direccion="$direccion">Estado</x-listado.encabezado>
                        <th scope="col" class="px-4 py-3"><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @foreach ($cuentas as $cuenta)
                        @php($saldo = (string) ($cuenta->saldo?->saldo ?? '0.00'))
                        <tr wire:key="fila-{{ $cuenta->id }}">
                            <td class="px-4 py-3 font-medium text-gray-900">{{ $cuenta->nombre }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $cuenta->tipo->label() }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $cuenta->persona?->nombre ?? '—' }}</td>
                            <td class="px-4 py-3 text-right font-medium {{ str_starts_with($saldo, '-') ? 'text-red-700' : 'text-gray-700' }}">{{ \App\Support\Formato::moneda($saldo) }}</td>
                            <td class="px-4 py-3">
                                <x-insignia :color="$cuenta->activa ? 'verde' : 'gris'">{{ $cuenta->activa ? 'Activa' : 'Inactiva' }}</x-insignia>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end gap-2">
                                    @can('update', $cuenta)
                                        <button type="button" wire:click="abrir({{ $cuenta->id }})"
                                                class="min-h-11 rounded-md border border-gray-300 bg-white px-3 text-sm font-medium text-gray-900 hover:bg-gray-50">Editar</button>
                                    @endcan
                                    @can('delete', $cuenta)
                                        <button type="button" wire:click="alternarActivo({{ $cuenta->id }})"
                                                class="min-h-11 rounded-md border border-gray-300 bg-white px-3 text-sm font-medium text-gray-900 hover:bg-gray-50">{{ $cuenta->activa ? 'Desactivar' : 'Reactivar' }}</button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Móvil: tarjetas con el nombre como título (RF-81) --}}
        <ul class="mt-3 space-y-3 md:hidden" aria-label="Cuentas">
            @foreach ($cuentas as $cuenta)
                @php($saldo = (string) ($cuenta->saldo?->saldo ?? '0.00'))
                <li wire:key="tarjeta-{{ $cuenta->id }}" class="rounded-xl border border-gray-200 bg-white px-4 py-3">
                    <p class="font-semibold text-gray-900">{{ $cuenta->nombre }}</p>
                    <p class="text-sm text-gray-700">{{ $cuenta->tipo->label() }}@if ($cuenta->persona) · {{ $cuenta->persona->nombre }}@endif</p>
                    <p class="text-sm font-medium {{ str_starts_with($saldo, '-') ? 'text-red-700' : 'text-gray-700' }}">Saldo: {{ \App\Support\Formato::moneda($saldo) }}</p>
                    <div class="mt-2">
                        <x-insignia :color="$cuenta->activa ? 'verde' : 'gris'">{{ $cuenta->activa ? 'Activa' : 'Inactiva' }}</x-insignia>
                    </div>
                    <div class="mt-3 flex gap-2">
                        @can('update', $cuenta)
                            <button type="button" wire:click="abrir({{ $cuenta->id }})"
                                    class="min-h-11 flex-1 rounded-md border border-gray-300 bg-white px-3 text-sm font-medium text-gray-900 hover:bg-gray-50">Editar</button>
                        @endcan
                        @can('delete', $cuenta)
                            <button type="button" wire:click="alternarActivo({{ $cuenta->id }})"
                                    class="min-h-11 flex-1 rounded-md border border-gray-300 bg-white px-3 text-sm font-medium text-gray-900 hover:bg-gray-50">{{ $cuenta->activa ? 'Desactivar' : 'Reactivar' }}</button>
                        @endcan
                    </div>
                </li>
            @endforeach
        </ul>

        <x-listado.paginacion :paginador="$cuentas" />
    @endif

    @if (auth()->user()->can('create', \App\Models\Cuenta::class) || auth()->user()->can('update', new \App\Models\Cuenta))
        <x-modal nombre="cuenta" :titulo="$cuentaId ? 'Editar cuenta' : 'Nueva cuenta'" :descartar="true">
            <x-formulario id="f-cuenta" wire:submit="guardar" :error-regla="$errorRegla">
                @if ($confirmandoSaldo)
                    <div role="alert" class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">{{ $fraseConfirmacion }}</div>
                @endif
                <div>
                    <x-etiqueta para="nombre" obligatorio>Nombre</x-etiqueta>
                    <input id="nombre" type="text" wire:model="nombre" maxlength="100" autocomplete="off" aria-required="true"
                           @error('nombre') aria-invalid="true" aria-describedby="nombre-error" @enderror
                           class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                    <x-error-campo para="nombre" />
                </div>
                <div>
                    <x-etiqueta para="tipo" obligatorio>Tipo</x-etiqueta>
                    <select id="tipo" wire:model="tipo" aria-required="true"
                            @error('tipo') aria-invalid="true" aria-describedby="tipo-error" @enderror
                            class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                        <option value="">Selecciona un tipo</option>
                        @foreach ($tipos as $t)
                            <option value="{{ $t->value }}">{{ $t->label() }}</option>
                        @endforeach
                    </select>
                    <x-error-campo para="tipo" />
                </div>
                <div>
                    <x-etiqueta para="personaId" :obligatorio="false">Custodio</x-etiqueta>
                    <select id="personaId" wire:model="personaId"
                            @error('personaId') aria-invalid="true" aria-describedby="personaId-error" @enderror
                            class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                        <option value="">Sin custodio</option>
                        @foreach ($custodios as $persona)
                            <option value="{{ $persona->id }}">{{ $persona->nombre }}</option>
                        @endforeach
                    </select>
                    <x-error-campo para="personaId" />
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <x-etiqueta para="saldoInicial" obligatorio>Saldo inicial</x-etiqueta>
                        <input id="saldoInicial" type="text" inputmode="decimal" wire:model="saldoInicial" autocomplete="off" aria-required="true"
                               @error('saldoInicial') aria-invalid="true" aria-describedby="saldoInicial-error" @enderror
                               class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-right text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                        <x-error-campo para="saldoInicial" />
                    </div>
                    <div>
                        <x-etiqueta para="fechaSaldoInicial" :obligatorio="false">Fecha del saldo inicial</x-etiqueta>
                        <input id="fechaSaldoInicial" type="date" wire:model="fechaSaldoInicial"
                               @error('fechaSaldoInicial') aria-invalid="true" aria-describedby="fechaSaldoInicial-error" @enderror
                               class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                        <x-error-campo para="fechaSaldoInicial" />
                    </div>
                </div>
                <p class="text-xs text-gray-600">Puede ser negativo. Solo los movimientos posteriores a esa fecha se suman al saldo.</p>
                <div>
                    <x-etiqueta para="notas" :obligatorio="false">Notas</x-etiqueta>
                    <input id="notas" type="text" wire:model="notas" maxlength="255" autocomplete="off"
                           @error('notas') aria-invalid="true" aria-describedby="notas-error" @enderror
                           class="mt-1 block min-h-11 w-full rounded-lg border border-gray-300 px-3 text-base shadow-sm focus:border-blue-700 focus:ring-2 focus:ring-blue-700 sm:text-sm">
                    <x-error-campo para="notas" />
                </div>
                <div class="pt-1">
                    <div class="flex items-center gap-2">
                        <input id="activa" type="checkbox" wire:model="activa" class="h-5 w-5 rounded border-gray-300 text-blue-700 focus:ring-blue-700">
                        <label for="activa" class="text-sm font-medium text-gray-700">Activa</label>
                    </div>
                    <x-error-campo para="activa" />
                </div>
            </x-formulario>

            <x-slot:pie>
                @if ($confirmandoSaldo)
                    <button type="button" wire:click="cancelarCambioDeSaldo"
                            class="min-h-11 rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-900 hover:bg-gray-50">Volver</button>
                    <button type="button" wire:click="confirmarCambioDeSaldo" wire:loading.attr="disabled" wire:target="confirmarCambioDeSaldo"
                            class="min-h-11 rounded-md bg-blue-700 px-4 py-2 text-sm font-medium text-white hover:bg-blue-800 disabled:opacity-50">Sí, cambiar el saldo y guardar</button>
                @else
                    <button type="button" x-on:click="cerrar()"
                            class="min-h-11 rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-900 hover:bg-gray-50">Cancelar</button>
                    <x-formulario.pie formulario="f-cuenta" :otro="! $cuentaId" />
                @endif
            </x-slot:pie>
        </x-modal>
    @endif
</div>
