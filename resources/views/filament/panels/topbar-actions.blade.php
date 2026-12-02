@php
    use App\Filament\Pages\Settings\SettingsHome;
    use App\Filament\Resources\CfdiResource;
    use App\Models\Cfdi;
    use App\Models\Csd;

    $pendingCount = Cfdi::query()->wherePending()->count();
    $failedCount = Cfdi::query()->whereFailed()->count();
    $expiringCount = Csd::query()->whereExpiring()->count();
    $alertCount = $pendingCount + $failedCount + $expiringCount;
@endphp

<div class="flex items-center gap-x-1">
    <a
        href="{{ CfdiResource::getUrl('index') }}"
        wire:navigate
        title="{{ $alertCount > 0 ? $alertCount.' alerta(s) de facturación y certificados' : 'Sin alertas de facturación' }}"
        class="relative inline-flex size-9 items-center justify-center rounded-lg text-gray-500 transition hover:bg-gray-100 hover:text-gray-700 focus-visible:bg-gray-100 focus-visible:outline-none dark:text-gray-400 dark:hover:bg-white/5 dark:hover:text-gray-200"
    >
        <x-filament::icon icon="heroicon-o-bell-alert" class="h-5 w-5" />

        @if ($alertCount > 0)
            <span class="absolute -end-0.5 -top-0.5 inline-flex min-w-4 items-center justify-center rounded-full bg-[#16A6A1] px-1 text-[10px] font-bold leading-4 text-white">
                {{ $alertCount > 9 ? '9+' : $alertCount }}
            </span>
        @endif
    </a>

    <a
        href="{{ SettingsHome::getUrl() }}"
        wire:navigate
        title="Settings Empresarial"
        class="inline-flex size-9 items-center justify-center rounded-lg text-gray-500 transition hover:bg-gray-100 hover:text-gray-700 focus-visible:bg-gray-100 focus-visible:outline-none dark:text-gray-400 dark:hover:bg-white/5 dark:hover:text-gray-200"
    >
        <x-filament::icon icon="heroicon-o-cog-6-tooth" class="h-5 w-5" />
    </a>
</div>
