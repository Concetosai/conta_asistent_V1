<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use Filament\Widgets\Widget;
use Override;

final class QuickActionsWidget extends Widget
{
    #[Override]
    protected string $view = 'filament.widgets.quick-actions-widget';

    #[Override]
    protected int|string|array $columnSpan = 1;

    #[Override]
    protected static ?int $sort = 0;
}
