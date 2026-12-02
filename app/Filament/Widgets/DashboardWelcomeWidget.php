<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Models\Emisor;
use Filament\Widgets\Widget;
use Override;

final class DashboardWelcomeWidget extends Widget
{
    public string $name = '';

    public ?string $companyName = null;

    public ?string $companyRfc = null;

    public string $today = '';

    #[Override]
    protected string $view = 'filament.widgets.dashboard-welcome-widget';

    #[Override]
    protected int|string|array $columnSpan = 'full';

    #[Override]
    protected static ?int $sort = -10;

    public function mount(): void
    {
        $emisor = Emisor::query()->first();

        $this->name = auth()->user()?->name ?? 'Bienvenido';
        $this->companyName = $emisor?->razon_social;
        $this->companyRfc = $emisor?->rfc;
        $this->today = ucfirst(now()->locale('es')->translatedFormat('l, d \d\e F \d\e Y'));
    }
}
