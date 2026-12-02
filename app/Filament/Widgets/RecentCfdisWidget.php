<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Filament\Resources\CfdiResource;
use App\Models\Cfdi;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Override;

final class RecentCfdisWidget extends TableWidget
{
    #[Override]
    protected int|string|array $columnSpan = 'full';

    #[Override]
    protected static ?int $sort = 3;

    #[Override]
    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Cfdi::query()
                ->with('receptor')
                ->latest('created_at')
                ->limit(6))
            ->heading('CFDIs recientes')
            ->description('Últimos comprobantes creados en el sistema.')
            ->columns([
                TextColumn::make('folio')
                    ->label('Folio')
                    ->placeholder('Sin folio'),
                TextColumn::make('receptor.nombre_fiscal')
                    ->label('Cliente')
                    ->limit(40)
                    ->placeholder('Sin receptor'),
                TextColumn::make('total')
                    ->label('Total')
                    ->money('MXN'),
                TextColumn::make('status')
                    ->label('Estado')
                    ->badge(),
                TextColumn::make('fecha')
                    ->label('Fecha')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('Sin fecha'),
            ])
            ->recordUrl(fn (Cfdi $record): string => CfdiResource::getUrl('view', ['record' => $record]))
            ->paginated(false)
            ->emptyStateHeading('Todavía no hay CFDIs')
            ->emptyStateDescription('Crea tu primera factura para verla aquí.')
            ->emptyStateIcon('heroicon-o-document-text')
            ->emptyStateActions([
                Action::make('create')
                    ->label('Crear factura')
                    ->icon('heroicon-o-plus')
                    ->url(CfdiResource::getUrl('create')),
            ]);
    }
}
