<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Models\Csd;
use Filament\Widgets\Widget;
use Override;

final class CsdStatusWidget extends Widget
{
    public ?Csd $csd = null;

    public ?int $daysRemaining = null;

    #[Override]
    protected string $view = 'filament.widgets.csd-status-widget';

    #[Override]
    protected int|string|array $columnSpan = 1;

    #[Override]
    protected static ?int $sort = 1;

    public function mount(): void
    {
        $this->csd = Csd::query()
            ->whereActive()
            ->whereNotExpired()
            ->orderBy('fecha_fin')
            ->first();

        if ($this->csd instanceof Csd) {
            $this->daysRemaining = (int) now()
                ->startOfDay()
                ->diffInDays($this->csd->fecha_fin->copy()->startOfDay(), false);
        }
    }
}
