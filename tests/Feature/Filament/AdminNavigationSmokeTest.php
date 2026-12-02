<?php

declare(strict_types=1);

use App\Models\Emisor;
use App\Models\User;

beforeEach(function (): void {
    $this->actingAs(User::factory()->create());
    Emisor::factory()->create();
});

it('renderiza las páginas principales del panel', function (string $routeName): void {
    $this->get(route($routeName))->assertOk();
})->with([
    'filament.admin.pages.emisor-settings',
    'filament.admin.resources.cfdis.index',
    'filament.admin.resources.cfdis.create',
    'filament.admin.resources.clave-prod-servs.index',
    'filament.admin.resources.clave-unidads.index',
    'filament.admin.resources.csds.index',
    'filament.admin.resources.csds.create',
    'filament.admin.resources.currencies.index',
    'filament.admin.resources.custom-units.index',
    'filament.admin.resources.forma-pagos.index',
    'filament.admin.resources.impuestos.index',
    'filament.admin.resources.invoice-series.index',
    'filament.admin.resources.invoice-series.create',
    'filament.admin.resources.metodo-pagos.index',
    'filament.admin.resources.objeto-imps.index',
    'filament.admin.resources.productos.index',
    'filament.admin.resources.productos.create',
    'filament.admin.resources.receptors.index',
    'filament.admin.resources.receptors.create',
    'filament.admin.resources.regimen-fiscals.index',
    'filament.admin.resources.tariff-classifications.index',
    'filament.admin.resources.tariff-classifications.create',
    'filament.admin.resources.tasa-o-cuotas.index',
    'filament.admin.resources.tipo-de-comprobantes.index',
    'filament.admin.resources.tipo-factors.index',
    'filament.admin.resources.tipo-relacions.index',
    'filament.admin.resources.uso-cfdis.index',
]);
