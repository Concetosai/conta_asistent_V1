@php
    $emisor = \App\Models\Emisor::query()->first();
@endphp

@if (filled($emisor?->razon_social))
    <div class="ms-4 hidden min-w-0 border-s border-gray-200 ps-4 xl:block dark:border-white/10">
        <div class="truncate text-xs font-semibold text-gray-700 dark:text-gray-200">
            {{ $emisor->razon_social }}
        </div>
        <div class="text-[11px] text-gray-500 dark:text-gray-400">
            {{ filled($emisor->rfc) ? $emisor->rfc : 'RFC pendiente' }}
        </div>
    </div>
@else
    <a
        href="{{ \App\Filament\Pages\EmisorSettings::getUrl() }}"
        wire:navigate
        class="ms-4 hidden rounded-lg bg-amber-50 px-3 py-1.5 text-xs font-medium text-amber-700 ring-1 ring-amber-600/20 xl:block dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-400/20"
    >
        Configura tu empresa
    </a>
@endif
