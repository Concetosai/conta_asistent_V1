@php
    use App\Filament\Pages\Settings\SettingsHome;
    use App\Filament\Resources\CfdiResource;
    use App\Filament\Resources\ProductoResource;
    use App\Filament\Resources\ReceptorResource;

    $actions = [
        [
            'label' => 'Nueva factura',
            'description' => 'Crear un CFDI desde cero',
            'icon' => 'heroicon-o-plus-circle',
            'href' => CfdiResource::getUrl('create'),
        ],
        [
            'label' => 'Nuevo cliente',
            'description' => 'Registrar un receptor',
            'icon' => 'heroicon-o-user-plus',
            'href' => ReceptorResource::getUrl('create'),
        ],
        [
            'label' => 'Nuevo producto',
            'description' => 'Agregar un concepto reutilizable',
            'icon' => 'heroicon-o-cube',
            'href' => ProductoResource::getUrl('create'),
        ],
        [
            'label' => 'Settings Empresarial',
            'description' => 'Revisar la configuración fiscal',
            'icon' => 'heroicon-o-cog-6-tooth',
            'href' => SettingsHome::getUrl(),
        ],
    ];
@endphp

<x-filament-widgets::widget>
    <x-filament::section heading="Accesos rápidos" description="Las operaciones más frecuentes.">
        <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-1">
            @foreach ($actions as $action)
                <a
                    href="{{ $action['href'] }}"
                    wire:navigate
                    class="group flex items-center gap-3 rounded-xl px-3 py-2.5 transition hover:bg-gray-50 focus-visible:bg-gray-50 focus-visible:outline-none dark:hover:bg-white/5 dark:focus-visible:bg-white/5"
                >
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-[#17365D]/5 text-[#17365D] dark:bg-[#16A6A1]/10 dark:text-[#5FE0DA]">
                        <x-filament::icon :icon="$action['icon']" class="h-4 w-4" />
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-sm font-semibold text-gray-950 dark:text-white">{{ $action['label'] }}</span>
                        <span class="block truncate text-xs text-gray-500 dark:text-gray-400">{{ $action['description'] }}</span>
                    </span>
                    <x-filament::icon
                        icon="heroicon-m-chevron-right"
                        class="h-4 w-4 shrink-0 text-gray-300 transition group-hover:text-gray-500 dark:text-gray-600"
                    />
                </a>
            @endforeach
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
