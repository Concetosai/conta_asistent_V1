@php
    use App\Filament\Resources\CsdResource;

    $isExpiring = $this->csd && $this->daysRemaining !== null && $this->daysRemaining <= 90;
    $csdStatus = $this->csd?->status?->getLabel() ?? 'Sin estado';
    $csdStatusColor = match ($this->csd?->status?->value) {
        'active' => 'success',
        'expired' => 'danger',
        'warning' => 'warning',
        default => 'gray',
    };
@endphp

<x-filament-widgets::widget>
    <x-filament::section heading="Certificado de sello digital" description="Estado del CSD activo.">
        @if ($this->csd)
            <div class="space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="truncate text-sm font-semibold text-gray-950 dark:text-white">
                            {{ $this->csd->no_certificado }}
                        </div>
                        <div class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                            RFC {{ $this->csd->rfc }}
                        </div>
                    </div>

                    <span @class([
                        'shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold',
                        'bg-green-500/10 text-green-400 ring-1 ring-green-500/20 dark:bg-green-500/15 dark:text-green-300' => $this->csd->status->value === 'active',
                        'bg-red-500/10 text-red-400 ring-1 ring-red-500/20 dark:bg-red-500/10 dark:text-red-300' => $this->csd->status->value === 'expired',
                        'bg-amber-500/10 text-amber-400 ring-1 ring-amber-500/20 dark:bg-amber-500/15 dark:text-amber-300' => $isExpiring,
                        'bg-gray-500/10 text-gray-400 ring-1 ring-gray-500/20 dark:bg-gray-500/15 dark:text-gray-300' => ! $isExpiring && $this->csd->status->value !== 'active',
                    ])>
                        {{ $csdStatus }}
                    </span>
                </div>

                <div class="rounded-xl bg-gray-50 px-3 py-3 ring-1 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10">
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-gray-500 dark:text-gray-400">Vence</span>
                        <span class="font-semibold text-gray-700 dark:text-gray-200">
                            {{ $this->csd->fecha_fin->format('d/m/Y') }}
                        </span>
                    </div>
                    <div class="mt-1 flex items-center justify-between text-xs">
                        <span class="text-gray-500 dark:text-gray-400">Días restantes</span>
                        <span @class([
                            'font-bold',
                            'text-amber-600 dark:text-amber-400' => $isExpiring,
                            'text-[#0F7F7B] dark:text-[#5FE0DA]' => ! $isExpiring,
                        ])>
                            {{ $this->daysRemaining !== null ? $this->daysRemaining : 'N/A' }}
                        </span>
                    </div>
                </div>

                @if ($isExpiring)
                    <p class="text-xs leading-5 text-amber-700 dark:text-amber-300">
                        Renueva el certificado antes de que expire para evitar interrupciones en el timbrado.
                    </p>
                @endif

                <a
                    href="{{ CsdResource::getUrl('index') }}"
                    wire:navigate
                    class="inline-flex text-sm font-semibold text-[#17365D] underline-offset-4 hover:underline dark:text-[#5FE0DA]"
                >
                    Gestionar certificados
                </a>
            </div>
        @else
            <div class="flex flex-col items-start gap-3">
                <span class="flex size-10 items-center justify-center rounded-xl bg-amber-50 text-amber-600 ring-1 ring-amber-600/20 dark:bg-amber-500/10 dark:text-amber-300">
                    <x-filament::icon icon="heroicon-o-shield-exclamation" class="h-5 w-5" />
                </span>
                <div>
                    <div class="text-sm font-semibold text-gray-950 dark:text-white">Sin CSD activo</div>
                    <p class="mt-1 text-xs leading-5 text-gray-500 dark:text-gray-400">
                        Sube y activa un certificado para poder timbrar facturas.
                    </p>
                </div>
                <a
                    href="{{ CsdResource::getUrl('create') }}"
                    wire:navigate
                    class="inline-flex text-sm font-semibold text-[#17365D] underline-offset-4 hover:underline dark:text-[#5FE0DA]"
                >
                    Subir certificado
                </a>
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
