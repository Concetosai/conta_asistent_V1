<?php

declare(strict_types=1);

use App\Enums\CfdiStatus;
use App\Filament\Resources\CfdiResource\Pages\ListCfdis;
use App\Models\Cfdi;
use App\Models\TipoDeComprobante;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

beforeEach(function (): void {
    TipoDeComprobante::factory()->create(['clave' => 'I', 'descripcion' => 'Ingreso']);
    $this->actingAs(User::factory()->create());
});

it('borra con soft delete un CFDI con error', function (): void {
    $cfdi = Cfdi::factory()->create([
        'status' => CfdiStatus::Failed,
        'error_message' => 'Error de prueba',
    ]);

    Livewire::test(ListCfdis::class)
        ->assertActionVisible(TestAction::make('delete')->table($cfdi))
        ->callAction(TestAction::make('delete')->table($cfdi))
        ->assertNotified();

    expect(Cfdi::withTrashed()->findOrFail($cfdi->getKey())->trashed())->toBeTrue()
        ->and(Cfdi::query()->whereKey($cfdi->getKey())->exists())->toBeFalse();
});

it('oculta la acción de borrar para CFDI que no están en error', function (CfdiStatus $status): void {
    $cfdi = Cfdi::factory()->create(['status' => $status]);

    Livewire::test(ListCfdis::class)
        ->assertActionHidden(TestAction::make('delete')->table($cfdi));

    expect($cfdi->refresh()->trashed())->toBeFalse();
})->with([
    CfdiStatus::Draft,
    CfdiStatus::Pending,
    CfdiStatus::Stamped,
    CfdiStatus::Cancelled,
]);
