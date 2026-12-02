<x-filament-panels::page>
    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
        <x-filament::section
            heading="Formato CFDI 4.0 estándar"
            description="Todos los comprobantes usan el formato fiscal vigente. La personalización visual del PDF todavía no está habilitada."
        >
            <div class="grid gap-3 sm:grid-cols-2">
                @foreach ([
                    'Logo y datos fiscales del emisor',
                    'RFC, razón social y régimen fiscal',
                    'Datos del receptor y uso del CFDI',
                    'Conceptos, cantidades y precios unitarios',
                    'Impuestos trasladados y retenidos',
                    'Total, moneda y forma de pago',
                    'UUID y fecha de timbrado',
                    'Sello digital y cadena original',
                ] as $item)
                    <div class="flex items-start gap-2 rounded-xl bg-gray-50 p-3 text-sm text-gray-700 ring-1 ring-gray-950/5 dark:bg-white/5 dark:text-gray-300 dark:ring-white/10">
                        <x-filament::icon icon="heroicon-m-check-circle" class="mt-0.5 h-4 w-4 shrink-0 text-[#16A6A1]" />
                        <span>{{ $item }}</span>
                    </div>
                @endforeach
            </div>
        </x-filament::section>

        <div class="rounded-2xl border border-dashed border-gray-300 bg-white p-6 dark:border-white/15 dark:bg-gray-900">
            <div class="portal-kicker">Disponibilidad</div>
            <h3 class="mt-2 text-base font-semibold text-gray-950 dark:text-white">Configuración pendiente</h3>
            <p class="mt-2 text-sm leading-6 text-gray-500 dark:text-gray-400">
                La edición de plantillas, colores y leyendas del PDF se incorporará en una fase posterior. Por ahora el
                sistema genera el formato fiscal estándar sin configuración adicional.
            </p>
            <div class="mt-4 rounded-xl bg-amber-50 px-3 py-2 text-xs font-medium text-amber-700 ring-1 ring-amber-600/20 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-400/20">
                Sin acciones disponibles
            </div>
        </div>
    </div>
</x-filament-panels::page>
