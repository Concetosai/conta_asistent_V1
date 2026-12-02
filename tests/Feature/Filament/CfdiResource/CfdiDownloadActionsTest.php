<?php

declare(strict_types=1);

use App\Enums\CfdiStatus;
use App\Filament\Resources\CfdiResource\Pages\ListCfdis;
use App\Filament\Resources\CfdiResource\Pages\ViewCfdi;
use App\Models\Cfdi;
use App\Models\TipoDeComprobante;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

beforeEach(function (): void {
    TipoDeComprobante::factory()->create(['clave' => 'I', 'descripcion' => 'Ingreso']);
    $this->actingAs(User::factory()->create());
});

it('oculta las descargas en la lista si el CFDI no está timbrado', function (CfdiStatus $status): void {
    $cfdi = Cfdi::factory()->create(['status' => $status]);

    Livewire::test(ListCfdis::class)
        ->assertActionHidden(TestAction::make('downloadPdf')->table($cfdi))
        ->assertActionHidden(TestAction::make('downloadXml')->table($cfdi));
})->with([
    CfdiStatus::Draft,
    CfdiStatus::Pending,
    CfdiStatus::Failed,
    CfdiStatus::Cancelled,
]);

it('muestra las descargas en la lista si el CFDI está timbrado', function (): void {
    $cfdi = Cfdi::factory()->stamped()->create();

    Livewire::test(ListCfdis::class)
        ->assertActionVisible(TestAction::make('downloadPdf')->table($cfdi))
        ->assertActionVisible(TestAction::make('downloadXml')->table($cfdi));
});

it('oculta las descargas en la vista si el CFDI no está timbrado', function (): void {
    $cfdi = Cfdi::factory()->create([
        'status' => CfdiStatus::Failed,
        'error_message' => 'Error de prueba',
    ]);

    Livewire::test(ViewCfdi::class, ['record' => $cfdi->getRouteKey()])
        ->assertActionHidden(TestAction::make('downloadPdf'))
        ->assertActionHidden(TestAction::make('downloadXml'));
});

it('muestra las descargas en la vista si el CFDI está timbrado', function (): void {
    $cfdi = Cfdi::factory()->stamped()->create();

    Livewire::test(ViewCfdi::class, ['record' => $cfdi->getRouteKey()])
        ->assertActionVisible(TestAction::make('downloadPdf'))
        ->assertActionVisible(TestAction::make('downloadXml'));
});
