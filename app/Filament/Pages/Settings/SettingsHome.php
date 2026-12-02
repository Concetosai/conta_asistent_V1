<?php

declare(strict_types=1);

namespace App\Filament\Pages\Settings;

use App\Models\Csd;
use App\Models\InvoiceSerie;
use App\Models\User;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Override;
use UnitEnum;

final class SettingsHome extends Page
{
    #[Override]
    protected string $view = 'filament.pages.settings.settings-home';

    #[Override]
    protected static ?string $slug = 'settings-empresarial';

    #[Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    #[Override]
    protected static string|UnitEnum|null $navigationGroup = 'Settings Empresarial';

    #[Override]
    protected static ?string $navigationLabel = 'Settings Empresarial';

    #[Override]
    protected static ?int $navigationSort = 100;

    #[Override]
    protected static ?string $title = 'Settings Empresarial';

    #[Override]
    protected static ?string $breadcrumb = 'Settings Empresarial';

    /**
     * @return array<string, mixed>
     */
    #[Override]
    protected function getViewData(): array
    {
        return [
            'csdCount' => Csd::query()->count(),
            'activeCsdCount' => Csd::query()->whereActive()->count(),
            'serieCount' => InvoiceSerie::query()->count(),
            'userCount' => User::query()->count(),
        ];
    }
}
