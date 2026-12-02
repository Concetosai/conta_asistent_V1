@php
    use App\Filament\Pages\EmisorSettings;
    use App\Filament\Pages\Settings\SatSettings;
    use App\Filament\Pages\Settings\SettingsHome;

    $routeName = request()->route()?->getName() ?? '';

    $satResourceSlugs = [
        'clave-prod-servs',
        'clave-unidads',
        'currencies',
        'custom-units',
        'forma-pagos',
        'impuestos',
        'metodo-pagos',
        'objeto-imps',
        'regimen-fiscals',
        'tariff-classifications',
        'tasa-o-cuotas',
        'tipo-de-comprobantes',
        'tipo-factors',
        'tipo-relacions',
        'uso-cfdis',
    ];

    $isSatResource = collect($satResourceSlugs)
        ->contains(fn (string $slug): bool => request()->routeIs("filament.admin.resources.{$slug}.*"));

    $isSettingsChildPage = str_starts_with($routeName, SettingsHome::getRouteName().'.');
    $isSettingsResource = request()->routeIs('filament.admin.resources.csds.*')
        || request()->routeIs('filament.admin.resources.invoice-series.*');
    $isEmisorSettings = $routeName === EmisorSettings::getRouteName();

    $backUrl = null;
    $backLabel = null;

    if ($isSatResource) {
        $backUrl = SatSettings::getUrl();
        $backLabel = 'Catálogos SAT';
    } elseif ($isSettingsChildPage || $isSettingsResource || $isEmisorSettings) {
        $backUrl = SettingsHome::getUrl();
        $backLabel = 'Settings Empresarial';
    }
@endphp

@if ($backUrl)
    <a
        href="{{ $backUrl }}"
        wire:navigate
        class="mb-3 inline-flex items-center gap-1.5 text-sm font-medium text-gray-500 transition hover:text-[#17365D] dark:text-gray-400 dark:hover:text-white"
    >
        <x-filament::icon icon="heroicon-m-arrow-left" class="h-4 w-4" />
        {{ $backLabel }}
    </a>
@endif
