<?php

declare(strict_types=1);

namespace App\Filament\Pages\Settings;

use Filament\Pages\Page;
use Override;

final class FormatosSettings extends Page
{
    #[Override]
    protected string $view = 'filament.pages.settings.formatos-settings';

    #[Override]
    protected static ?string $slug = 'settings-empresarial/formatos';

    #[Override]
    protected static ?string $title = 'Formatos de factura';

    #[Override]
    protected static ?string $breadcrumb = 'Formatos de factura';

    #[Override]
    protected static bool $shouldRegisterNavigation = false;
}
