<x-filament-panels::page>
    <div class="mb-6 max-w-3xl">
        <div class="portal-kicker">Catálogos oficiales</div>
        <p class="mt-2 text-sm leading-6 text-gray-500 dark:text-gray-400">
            Consulta las claves publicadas por el SAT. La mayoría de los catálogos se sincronizan desde el catálogo
            oficial y no requieren edición manual.
        </p>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($catalogs as $catalog)
            <x-portal.settings-card
                :title="$catalog['title']"
                :description="$catalog['description']"
                :icon="$catalog['icon']"
                :href="$catalog['href']"
                :badge="$catalog['badge']"
            />
        @endforeach
    </div>
</x-filament-panels::page>
