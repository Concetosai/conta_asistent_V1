<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Widgets\CsdStatusWidget;
use App\Filament\Widgets\DashboardStatsWidget;
use App\Filament\Widgets\DashboardWelcomeWidget;
use App\Filament\Widgets\QuickActionsWidget;
use App\Filament\Widgets\RecentCfdisWidget;
use Filament\Pages\Dashboard as BaseDashboard;
use Override;

final class Dashboard extends BaseDashboard
{
    #[Override]
    protected static ?string $navigationLabel = 'Escritorio';

    #[Override]
    protected static ?string $title = 'Escritorio';

    #[Override]
    protected static ?string $breadcrumb = 'Escritorio';

    #[Override]
    public function getSubheading(): ?string
    {
        return 'Resumen operativo de tu facturación.';
    }

    /**
     * @return array<class-string>
     */
    #[Override]
    public function getWidgets(): array
    {
        return [
            DashboardWelcomeWidget::class,
            DashboardStatsWidget::class,
            QuickActionsWidget::class,
            CsdStatusWidget::class,
            RecentCfdisWidget::class,
        ];
    }
}
