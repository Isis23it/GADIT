{{-- Botones «Exportar» de un listado (RF-07). El componente Livewire debe tener el método exportar($formato). --}}
<div {{ $attributes->class(['flex items-center gap-2']) }}>
    <span class="text-sm text-gray-600">Exportar</span>
    <button type="button" wire:click="exportar('csv')" wire:loading.attr="disabled" wire:target="exportar"
            class="inline-flex min-h-11 items-center rounded-lg border border-gray-300 bg-white px-4 text-sm font-medium text-gray-700 hover:bg-gray-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">CSV</button>
    <button type="button" wire:click="exportar('xlsx')" wire:loading.attr="disabled" wire:target="exportar"
            class="inline-flex min-h-11 items-center rounded-lg border border-gray-300 bg-white px-4 text-sm font-medium text-gray-700 hover:bg-gray-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Excel</button>
</div>
