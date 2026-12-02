<?php

declare(strict_types=1);

namespace App\Providers;

use App\Services\Pac\Contracts\PacServiceInterface;
use App\Services\Pac\SendFactura\SendFacturaPacService;
use App\Services\Pac\Finkok\FinkokSettingsFactory;
use App\Services\SendFactura\CancelCfdiService;
use App\Services\SendFactura\SendFacturaClient;
use App\Services\SendFactura\StampCfdiService;
use Illuminate\Support\ServiceProvider;
use PhpCfdi\Finkok\FinkokSettings;

final class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Finkok (existente)
        $this->app->singleton(
            FinkokSettings::class,
            fn (): FinkokSettings => FinkokSettingsFactory::make(),
        );

        $this->app->bind(PacServiceInterface::class, SendFacturaPacService::class);

        // SendFactura — cliente SOAP de timbrado
        $this->app->bind('sendfactura.stamp.client', function (): SendFacturaClient {
            $env  = config('sendfactura.env');
            $wsdl = config("sendfactura.endpoints.{$env}.stamp");

            return new SendFacturaClient(
                wsdl: $wsdl,
                credentials: config('sendfactura.credentials'),
            );
        });

        // SendFactura — cliente SOAP de cancelación
        $this->app->bind('sendfactura.cancel.client', function (): SendFacturaClient {
            $env  = config('sendfactura.env');
            $wsdl = config("sendfactura.endpoints.{$env}.cancel");

            return new SendFacturaClient(
                wsdl: $wsdl,
                credentials: config('sendfactura.credentials'),
            );
        });

        // Servicios de alto nivel
        $this->app->bind(StampCfdiService::class, function ($app): StampCfdiService {
            return new StampCfdiService($app->make('sendfactura.stamp.client'));
        });

        $this->app->bind(CancelCfdiService::class, function ($app): CancelCfdiService {
            return new CancelCfdiService($app->make('sendfactura.cancel.client'));
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
