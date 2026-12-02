@props([
    'title',
    'description',
    'href',
    'icon' => 'heroicon-o-cog-6-tooth',
    'badge' => null,
    'meta' => null,
])

@php
    $isEditable = $badge === 'Editable';
@endphp

<a
    href="{{ $href }}"
    wire:navigate
    {{ $attributes->class('portal-settings-card group flex gap-4 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-gray-900') }}
>
    <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-[#17365D]/5 text-[#17365D] ring-1 ring-[#17365D]/10 dark:bg-[#16A6A1]/10 dark:text-[#5FE0DA] dark:ring-[#16A6A1]/20">
        <x-filament::icon :icon="$icon" class="h-5 w-5" />
    </span>

    <span class="min-w-0 flex-1">
        <span class="flex flex-wrap items-center gap-2">
            <span class="font-semibold text-gray-950 dark:text-white">{{ $title }}</span>

            @if ($badge)
                <span @class([
                    'rounded-full px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide',
                    'bg-[#16A6A1]/10 text-[#0F7F7B] dark:bg-[#16A6A1]/15 dark:text-[#5FE0DA]' => $isEditable,
                    'bg-gray-100 text-gray-500 dark:bg-white/5 dark:text-gray-400' => ! $isEditable,
                ])>
                    {{ $badge }}
                </span>
            @endif
        </span>

        <span class="mt-1 block text-sm leading-5 text-gray-500 dark:text-gray-400">
            {{ $description }}
        </span>

        @if ($meta)
            <span class="mt-2 block text-xs font-medium text-gray-400 dark:text-gray-500">
                {{ $meta }}
            </span>
        @endif
    </span>

    <x-filament::icon
        icon="heroicon-m-arrow-up-right"
        class="mt-1 h-4 w-4 shrink-0 text-gray-300 transition group-hover:text-[#16A6A1] dark:text-gray-600"
    />
</a>
