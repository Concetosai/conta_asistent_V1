<?php

declare(strict_types=1);

namespace App\Filament\Pages\Settings;

use App\Filament\Resources\ClaveProdServResource;
use App\Filament\Resources\ClaveUnidadResource;
use App\Filament\Resources\CurrencyResource;
use App\Filament\Resources\CustomUnitResource;
use App\Filament\Resources\FormaPagoResource;
use App\Filament\Resources\ImpuestoResource;
use App\Filament\Resources\MetodoPagoResource;
use App\Filament\Resources\ObjetoImpResource;
use App\Filament\Resources\RegimenFiscalResource;
use App\Filament\Resources\TariffClassificationResource;
use App\Filament\Resources\TasaOCuotaResource;
use App\Filament\Resources\TipoDeComprobanteResource;
use App\Filament\Resources\TipoFactorResource;
use App\Filament\Resources\TipoRelacionResource;
use App\Filament\Resources\UsoCfdiResource;
use Filament\Pages\Page;
use Override;

final class SatSettings extends Page
{
    #[Override]
    protected string $view = 'filament.pages.settings.sat-settings';

    #[Override]
    protected static ?string $slug = 'settings-empresarial/sat';

    #[Override]
    protected static ?string $title = 'Catálogos SAT';

    #[Override]
    protected static ?string $breadcrumb = 'Catálogos SAT';

    #[Override]
    protected static bool $shouldRegisterNavigation = false;

    /**
     * @return array<string, mixed>
     */
    #[Override]
    protected function getViewData(): array
    {
        return [
            'catalogs' => [
                [
                    'title' => 'Claves de producto y servicio',
                    'description' => 'Catálogo del SAT para identificar bienes y servicios en cada concepto.',
                    'icon' => 'heroicon-o-rectangle-stack',
                    'href' => ClaveProdServResource::getUrl('index'),
                    'badge' => 'Solo lectura',
                ],
                [
                    'title' => 'Claves de unidad',
                    'description' => 'Unidades de medida autorizadas para los conceptos de la factura.',
                    'icon' => 'heroicon-o-scale',
                    'href' => ClaveUnidadResource::getUrl('index'),
                    'badge' => 'Solo lectura',
                ],
                [
                    'title' => 'Monedas',
                    'description' => 'Monedas y tipos de cambio utilizados por el CFDI.',
                    'icon' => 'heroicon-o-currency-dollar',
                    'href' => CurrencyResource::getUrl('index'),
                    'badge' => 'Solo lectura',
                ],
                [
                    'title' => 'Unidades personalizadas',
                    'description' => 'Unidades propias de la empresa para operar con el catálogo SAT.',
                    'icon' => 'heroicon-o-scale',
                    'href' => CustomUnitResource::getUrl('index'),
                    'badge' => 'Solo lectura',
                ],
                [
                    'title' => 'Formas de pago',
                    'description' => 'Formas de pago reconocidas por el SAT para el comprobante.',
                    'icon' => 'heroicon-o-credit-card',
                    'href' => FormaPagoResource::getUrl('index'),
                    'badge' => 'Solo lectura',
                ],
                [
                    'title' => 'Impuestos',
                    'description' => 'Claves de impuestos federales aplicables a los conceptos.',
                    'icon' => 'heroicon-o-calculator',
                    'href' => ImpuestoResource::getUrl('index'),
                    'badge' => 'Solo lectura',
                ],
                [
                    'title' => 'Métodos de pago',
                    'description' => 'Pago en una sola exhibición o en parcialidades.',
                    'icon' => 'heroicon-o-banknotes',
                    'href' => MetodoPagoResource::getUrl('index'),
                    'badge' => 'Solo lectura',
                ],
                [
                    'title' => 'Objeto de impuesto',
                    'description' => 'Indica si el concepto es objeto de impuesto, exento o no aplica.',
                    'icon' => 'heroicon-o-adjustments-horizontal',
                    'href' => ObjetoImpResource::getUrl('index'),
                    'badge' => 'Solo lectura',
                ],
                [
                    'title' => 'Regímenes fiscales',
                    'description' => 'Regímenes fiscales del emisor y del receptor.',
                    'icon' => 'heroicon-o-building-office-2',
                    'href' => RegimenFiscalResource::getUrl('index'),
                    'badge' => 'Solo lectura',
                ],
                [
                    'title' => 'Clasificación arancelaria',
                    'description' => 'Fracciones arancelarias para operaciones de comercio exterior.',
                    'icon' => 'heroicon-o-globe-americas',
                    'href' => TariffClassificationResource::getUrl('index'),
                    'badge' => 'Editable',
                ],
                [
                    'title' => 'Tasas o cuotas',
                    'description' => 'Tasas y cuotas de impuestos configuradas por el SAT.',
                    'icon' => 'heroicon-o-presentation-chart-line',
                    'href' => TasaOCuotaResource::getUrl('index'),
                    'badge' => 'Solo lectura',
                ],
                [
                    'title' => 'Tipos de comprobante',
                    'description' => 'Ingreso, egreso, traslado, nómina y pago.',
                    'icon' => 'heroicon-o-document-duplicate',
                    'href' => TipoDeComprobanteResource::getUrl('index'),
                    'badge' => 'Solo lectura',
                ],
                [
                    'title' => 'Tipos de factor',
                    'description' => 'Factor de cálculo para traslados y retenciones de impuestos.',
                    'icon' => 'heroicon-o-adjustments-horizontal',
                    'href' => TipoFactorResource::getUrl('index'),
                    'badge' => 'Solo lectura',
                ],
                [
                    'title' => 'Tipos de relación',
                    'description' => 'Claves para relacionar comprobantes en notas de crédito.',
                    'icon' => 'heroicon-o-link',
                    'href' => TipoRelacionResource::getUrl('index'),
                    'badge' => 'Solo lectura',
                ],
                [
                    'title' => 'Usos del CFDI',
                    'description' => 'Uso fiscal que el receptor dará al comprobante.',
                    'icon' => 'heroicon-o-identification',
                    'href' => UsoCfdiResource::getUrl('index'),
                    'badge' => 'Solo lectura',
                ],
            ],
        ];
    }
}
