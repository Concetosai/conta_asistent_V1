<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Models\Cfdi;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Override;

final class DashboardStatsWidget extends StatsOverviewWidget
{
    #[Override]
    protected ?string $heading = 'Resumen del mes';

    #[Override]
    protected ?string $description = 'Actividad de facturación del mes en curso.';

    #[Override]
    protected int|string|array $columnSpan = 'full';

    #[Override]
    protected static ?int $sort = -9;

    /**
     * @return array<Stat>
     */
    #[Override]
    protected function getStats(): array
    {
        $stampedThisMonth = Cfdi::query()
            ->whereStamped()
            ->whereBetween('fecha', [now()->startOfMonth(), now()->endOfMonth()]);

        $stampedCount = (clone $stampedThisMonth)->count();
        $billedTotal = (clone $stampedThisMonth)->sum('total');

        $draftCount = Cfdi::query()->whereDraft()->count();
        $pendingCount = Cfdi::query()->wherePending()->count();
        $failedCount = Cfdi::query()->whereFailed()->count();
        $attentionCount = $pendingCount + $failedCount;

        return [
            Stat::make('Facturas timbradas', (string) $stampedCount)
                ->description('CFDIs timbrados este mes')
                ->descriptionIcon('heroicon-m-check-circle')
                ->color('success'),
            Stat::make('Total facturado', '$ '.number_format((float) $billedTotal, 2, '.', ','))
                ->description('Importe de CFDIs timbrados')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('info'),
            Stat::make('Borradores', (string) $draftCount)
                ->description('Pendientes de enviar a timbrado')
                ->descriptionIcon('heroicon-m-pencil-square')
                ->color('gray'),
            Stat::make('Requieren atención', (string) $attentionCount)
                ->description($pendingCount.' en proceso · '.$failedCount.' con error')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color($attentionCount > 0 ? 'danger' : 'gray'),
        ];
    }
}
