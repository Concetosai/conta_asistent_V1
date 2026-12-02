<x-filament-widgets::widget>
    <section class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-[#17365D] to-[#16A6A1] px-6 py-6 text-white shadow-2xl ring-4 ring-[#17365D]/20 sm:px-8">
        <div class="pointer-events-none absolute -end-16 -top-20 size-72 rounded-full bg-white/10 blur-3xl filter blur"></div>
        <div class="pointer-events-none absolute -bottom-24 start-1/3 size-64 rounded-full bg-white/5 blur-3xl"></div>

        <div class="relative flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl">
                <div class="text-[11px] font-bold uppercase tracking-[0.2em] text-[#5FE0DA]">
                    Facturación CFDI 4.0
                </div>
                <h2 class="mt-2 text-2xl font-semibold tracking-tight sm:text-3xl lg:text-4xl">
                    Hola, {{ $name }}
                </h2>
                <p class="mt-2 text-sm leading-6 text-white/70">
                    {{ $today }}. Revisa tus operaciones y mantén al día la configuración fiscal de la empresa.
                </p>
            </div>

            <div class="rounded-2xl border border-white/15 bg-white/5 px-5 py-3 backdrop-blur max-w-xs">
                @if (filled($companyName))
                    <div class="text-xs uppercase tracking-wide text-white/50">Empresa activa</div>
                    <div class="mt-1 max-w-xs truncate text-sm font-semibold">{{ $companyName }}</div>
                    <div class="mt-0.5 text-xs text-white/60">{{ $companyRfc ?: 'RFC pendiente' }}</div>
                @else
                    <div class="text-xs uppercase tracking-wide text-white/50">Empresa</div>
                    <a
                        href="{{ \App\Filament\Pages\EmisorSettings::getUrl() }}"
                        wire:navigate
                        class="mt-1 inline-flex text-sm font-semibold text-[#5FE0DA] underline-offset-4 hover:underline"
                    >
                        Configura los datos fiscales
                    </a>
                @endif
            </div>
        </div>
    </section>
</x-filament-widgets::widget>
