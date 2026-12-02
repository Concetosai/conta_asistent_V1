<?php

declare(strict_types=1);

namespace App\Filament\Pages\Settings;

use Filament\Pages\Page;
use Override;

final class ServiciosSettings extends Page
{
    #[Override]
    protected string $view = 'filament.pages.settings.servicios-settings';

    #[Override]
    protected static ?string $slug = 'settings-empresarial/servicios';

    #[Override]
    protected static ?string $title = 'Servicios y PAC';

    #[Override]
    protected static ?string $breadcrumb = 'Servicios y PAC';

    #[Override]
    protected static bool $shouldRegisterNavigation = false;

    /**
     * @return array<string, mixed>
     */
    #[Override]
    protected function getViewData(): array
    {
        $credentials = config('sendfactura.credentials');
        $stampEndpoint = config('sendfactura.endpoints.'.config('sendfactura.env').'.stamp');

        return [
            'pac' => [
                'name' => 'SendFactura',
                'environment' => config('sendfactura.env') === 'prod' ? 'Producción' : 'Demo',
                'isProduction' => config('sendfactura.env') === 'prod',
                'hasCredentials' => collect($credentials)->filter(fn (mixed $value): bool => filled($value))->count() === count($credentials),
                'endpointHost' => is_string($stampEndpoint) ? parse_url($stampEndpoint, PHP_URL_HOST) : null,
            ],
            'mail' => [
                'mailer' => config('mail.default'),
                'fromAddress' => config('mail.from.address'),
            ],
        ];
    }
}
