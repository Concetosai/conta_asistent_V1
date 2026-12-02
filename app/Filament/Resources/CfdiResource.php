<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\CfdiStatus;
use App\Enums\TipoDeComprobanteEnum;
use App\Filament\Resources\CfdiResource\Pages\CreateCfdi;
use App\Filament\Resources\CfdiResource\Pages\EditCfdi;
use App\Filament\Resources\CfdiResource\Pages\ListCfdis;
use App\Filament\Resources\CfdiResource\Pages\ViewCfdi;
use App\Jobs\StampCfdiJob;
use App\Models\Cfdi;
use App\Models\Currency;
use App\Models\FormaPago;
use App\Models\MetodoPago;
use App\Models\Producto;
use App\Models\Receptor;
use App\Models\TipoRelacion;
use App\Models\UsoCfdi;
use BackedEnum;
use DOMDocument;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Override;
use UnitEnum;

final class CfdiResource extends Resource
{
    #[Override]
    protected static ?string $model = Cfdi::class;

    #[Override]
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    #[Override]
    protected static string|UnitEnum|null $navigationGroup = 'Operaciones';

    #[Override]
    protected static ?string $navigationLabel = 'CFDI emitidos';

    #[Override]
    protected static ?int $navigationSort = 2;

    #[Override]
    protected static ?string $modelLabel = 'CFDI';

    #[Override]
    protected static ?string $pluralModelLabel = 'CFDIs';

    #[Override]
    public static function getNavigationBadge(): ?string
    {
        $count = Cfdi::query()->wherePending()->count();

        return $count > 0 ? (string) $count : null;
    }

    #[Override]
    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'warning';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('cfdi-tabs')
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make('Datos Generales')
                            ->schema(self::datosGeneralesFields()),
                        Tab::make('Conceptos')
                            ->schema([
                                self::conceptosRepeater(),
                            ]),
                        Tab::make('Relacionados')
                            ->visible(fn (Get $get): bool => $get('tipo_comprobante') === TipoDeComprobanteEnum::Egreso->value)
                            ->schema(self::relacionadosFields()),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('folio')
                    ->label('Folio')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('serie.codigo')
                    ->label('Serie')
                    ->toggleable(),
                TextColumn::make('receptor.nombre_fiscal')
                    ->label('Receptor')
                    ->searchable()
                    ->limit(40),
                TextColumn::make('total')
                    ->label('Total')
                    ->money('MXN')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Estado')
                    ->badge(),
                TextColumn::make('fecha')
                    ->label('Fecha')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('uuid')
                    ->label('UUID')
                    ->limit(20)
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                Action::make('timbrar')
                    ->label('Timbrar')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('primary')
                    ->requiresConfirmation()
                    ->visible(fn (Cfdi $record): bool => $record->status === CfdiStatus::Draft)
                    ->action(function (Cfdi $record): void {
                        dispatch(new StampCfdiJob($record));
                        Notification::make()
                            ->success()
                            ->title('CFDI enviado a timbrado')
                            ->send();
                    }),
                ViewAction::make(),
                Action::make('downloadPdf')
                    ->label('Descargar PDF')
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('info')
                    ->visible(fn (Cfdi $record): bool => $record->status === CfdiStatus::Stamped && ! empty($record->xml_stamped))
                    ->action(function (Cfdi $record) {
                        $pdfContent = app(\App\Services\Pdf\CfdiPdfService::class)->generate($record->xml_stamped);

                        return response()->streamDownload(function () use ($pdfContent) {
                            echo $pdfContent;
                        }, "CFDI_{$record->uuid}.pdf", ['Content-Type' => 'application/pdf']);
                    }),
                Action::make('downloadXml')
                    ->label('Descargar XML')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->visible(fn (Cfdi $record): bool => $record->status === CfdiStatus::Stamped && ! empty($record->xml_stamped))
                    ->action(function (Cfdi $record) {
                        return response()->streamDownload(function () use ($record) {
                            $dom = new DOMDocument('1.0', 'utf-8');
                            $dom->preserveWhiteSpace = false;
                            $dom->formatOutput = true;
                            $dom->loadXML($record->xml_stamped);
                            echo $dom->saveXML();
                        }, "CFDI_{$record->uuid}.xml", [
                            'Content-Type' => 'application/xml',
                        ]);
                    }),
                EditAction::make()
                    ->visible(fn (Cfdi $record): bool => $record->status === CfdiStatus::Draft),
                DeleteAction::make()
                    ->label('Borrar')
                    ->requiresConfirmation()
                    ->modalHeading('Borrar CFDI con error')
                    ->modalDescription('El CFDI se eliminará de la lista, pero quedará registrado para auditoría.')
                    ->successNotificationTitle('CFDI borrado')
                    ->visible(fn (Cfdi $record): bool => $record->status === CfdiStatus::Failed),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCfdis::route('/'),
            'create' => CreateCfdi::route('/create'),
            'view' => ViewCfdi::route('/{record}'),
            'edit' => EditCfdi::route('/{record}/edit'),
        ];
    }

    #[Override]
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['conceptos.impuestos', 'cfdiRelacionados', 'receptor', 'serie']);
    }

    /**
     * @return array<int, mixed>
     */
    private static function datosGeneralesFields(): array
    {
        return [
            Select::make('receptor_id')
                ->label('Receptor')
                ->required()
                ->searchable()
                ->getSearchResultsUsing(
                    fn (string $search): array => Receptor::query()
                        ->where('nombre_fiscal', 'ilike', '%'.$search.'%')
                        ->orWhere('rfc', 'ilike', '%'.$search.'%')
                        ->limit(50)
                        ->get()
                        ->mapWithKeys(fn (Receptor $r): array => [$r->id => $r->rfc.' — '.$r->nombre_fiscal])
                        ->all()
                )
                ->getOptionLabelUsing(function (?int $value): ?string {
                    if ($value === null) {
                        return null;
                    }

                    $receptor = Receptor::query()->find($value);

                    return $receptor !== null ? $receptor->rfc.' — '.$receptor->nombre_fiscal : null;
                }),
            Select::make('tipo_comprobante')
                ->label('Tipo de comprobante')
                ->required()
                ->live()
                ->default(TipoDeComprobanteEnum::Ingreso->value)
                ->options([
                    TipoDeComprobanteEnum::Ingreso->value => 'I — Ingreso',
                    TipoDeComprobanteEnum::Egreso->value => 'E — Egreso',
                ]),
            Select::make('invoice_serie_id')
                ->label('Serie')
                ->relationship('serie', 'codigo')
                ->searchable()
                ->preload(),
            Select::make('forma_pago_clave')
                ->label('Forma de pago')
                ->required()
                ->options(fn (): array => FormaPago::query()
                    ->orderBy('clave')
                    ->pluck('descripcion', 'clave')
                    ->map(fn (string $descripcion, string $clave): string => $clave.' — '.$descripcion)
                    ->all()),
            Select::make('metodo_pago_clave')
                ->label('Método de pago')
                ->required()
                ->options(fn (): array => MetodoPago::query()
                    ->orderBy('clave')
                    ->pluck('descripcion', 'clave')
                    ->map(fn (string $descripcion, string $clave): string => $clave.' — '.$descripcion)
                    ->all()),
            Select::make('moneda_clave')
                ->label('Moneda')
                ->required()
                ->default('MXN')
                ->live()
                ->options(fn (): array => Currency::query()
                    ->orderBy('clave')
                    ->pluck('descripcion', 'clave')
                    ->map(fn (string $descripcion, string $clave): string => $clave.' — '.$descripcion)
                    ->all()),
            TextInput::make('tipo_cambio')
                ->label('Tipo de cambio')
                ->numeric()
                ->step(0.000001)
                ->visible(fn (Get $get): bool => $get('moneda_clave') !== 'MXN' && $get('moneda_clave') !== null),
            TextInput::make('lugar_expedicion')
                ->label('Lugar de expedición (CP)')
                ->required()
                ->maxLength(5)
                ->minLength(5),
            Select::make('uso_cfdi_clave')
                ->label('Uso CFDI')
                ->required()
                ->options(fn (): array => UsoCfdi::query()
                    ->orderBy('clave')
                    ->pluck('descripcion', 'clave')
                    ->map(fn (string $descripcion, string $clave): string => $clave.' — '.$descripcion)
                    ->all()),
            TextInput::make('subtotal')
                ->label('Subtotal')
                ->disabled()
                ->dehydrated(false)
                ->prefix('$'),
            TextInput::make('total_traslados')
                ->label('Total traslados')
                ->disabled()
                ->dehydrated(false)
                ->prefix('$'),
            TextInput::make('total_retenciones')
                ->label('Total retenciones')
                ->disabled()
                ->dehydrated(false)
                ->prefix('$'),
            TextInput::make('total')
                ->label('Total')
                ->disabled()
                ->dehydrated(false)
                ->prefix('$'),
        ];
    }

    private static function conceptosRepeater(): Repeater
    {
        return Repeater::make('conceptos')
            ->label('Conceptos')
            ->required()
            ->minItems(1)
            ->defaultItems(1)
            ->columnSpanFull()
            ->addActionLabel('Agregar concepto')
            ->schema([
                Select::make('producto_id')
                    ->label('Producto')
                    ->searchable()
                    ->live()
                    ->options(fn (): array => Producto::query()
                        ->orderBy('descripcion')
                        ->limit(50)
                        ->get()
                        ->mapWithKeys(fn (Producto $p): array => [$p->id => $p->clave_prod_serv.' — '.$p->descripcion])
                        ->all())
                    ->getSearchResultsUsing(
                        fn (string $search): array => Producto::query()
                            ->where('descripcion', 'ilike', '%'.$search.'%')
                            ->limit(50)
                            ->get()
                            ->mapWithKeys(fn (Producto $p): array => [$p->id => $p->clave_prod_serv.' — '.$p->descripcion])
                            ->all()
                    )
                    ->getOptionLabelUsing(function (?int $value): ?string {
                        if ($value === null) {
                            return null;
                        }

                        $producto = Producto::query()->find($value);

                        return $producto !== null ? $producto->clave_prod_serv.' — '.$producto->descripcion : null;
                    })
                    ->afterStateUpdated(function (?int $state, Set $set): void {
                        if ($state === null) {
                            return;
                        }

                        $producto = Producto::query()->find($state);
                        if ($producto === null) {
                            return;
                        }

                        $set('clave_prod_serv', $producto->clave_prod_serv);
                        $set('clave_unidad', $producto->clave_unidad);
                        $set('descripcion', $producto->descripcion);
                        $set('valor_unitario', (string) $producto->precio_unitario);
                        $set('objeto_imp_clave', $producto->objeto_imp_clave);
                    }),
                TextInput::make('clave_prod_serv')
                    ->label('Clave ProdServ')
                    ->required(),
                TextInput::make('clave_unidad')
                    ->label('Clave Unidad')
                    ->required(),
                TextInput::make('no_identificacion')
                    ->label('No. identificación')
                    ->maxLength(100),
                TextInput::make('descripcion')
                    ->label('Descripción')
                    ->required()
                    ->columnSpanFull(),
                TextInput::make('cantidad')
                    ->label('Cantidad')
                    ->numeric()
                    ->required()
                    ->default('1')
                    ->minValue(0)
                    ->step(0.000001)
                    ->live(onBlur: true),
                TextInput::make('valor_unitario')
                    ->label('Valor unitario')
                    ->numeric()
                    ->required()
                    ->minValue(0)
                    ->step(0.000001)
                    ->live(onBlur: true),
                TextInput::make('descuento')
                    ->label('Descuento')
                    ->numeric()
                    ->default('0')
                    ->minValue(0),
                TextInput::make('importe')
                    ->label('Importe')
                    ->disabled()
                    ->dehydrated(false),
                Select::make('objeto_imp_clave')
                    ->label('Objeto Imp.')
                    ->required()
                    ->options([
                        '01' => '01 - No objeto',
                        '02' => '02 - Sí objeto',
                        '03' => '03 - Sí objeto, no obligado al desglose',
                    ]),
                Repeater::make('impuestos')
                    ->label('Impuestos')
                    ->columnSpanFull()
                    ->defaultItems(0)
                    ->schema([
                        Select::make('tipo')
                            ->label('Tipo')
                            ->required()
                            ->options([
                                'traslado' => 'Traslado',
                                'retencion' => 'Retención',
                            ]),
                        Select::make('impuesto_clave')
                            ->label('Impuesto')
                            ->required()
                            ->options([
                                '001' => '001 - ISR',
                                '002' => '002 - IVA',
                                '003' => '003 - IEPS',
                            ]),
                        Select::make('tipo_factor')
                            ->label('Tipo Factor')
                            ->required()
                            ->options([
                                'Tasa' => 'Tasa',
                                'Cuota' => 'Cuota',
                                'Exento' => 'Exento',
                            ]),
                        TextInput::make('base')
                            ->label('Base')
                            ->numeric()
                            ->required(),
                        TextInput::make('tasa_o_cuota')
                            ->label('Tasa o Cuota')
                            ->numeric()
                            ->step(0.000001),
                        TextInput::make('importe')
                            ->label('Importe')
                            ->numeric()
                            ->required(),
                    ])
                    ->columns(3),
            ])
            ->columns(2);
    }

    /**
     * @return array<int, mixed>
     */
    private static function relacionadosFields(): array
    {
        return [
            Select::make('cfdi_relacionados_tipo')
                ->label('Tipo de relación')
                ->options(fn (): array => TipoRelacion::query()
                    ->orderBy('clave')
                    ->pluck('descripcion', 'clave')
                    ->map(fn (string $descripcion, string $clave): string => $clave.' — '.$descripcion)
                    ->all()),
            Repeater::make('cfdi_relacionados')
                ->label('CFDIs relacionados')
                ->defaultItems(0)
                ->schema([
                    Select::make('uuid_relacionado')
                        ->label('CFDI relacionado')
                        ->required()
                        ->searchable()
                        ->live()
                        ->getSearchResultsUsing(function (string $search, Get $get): array {
                            $receptorId = $get('../../receptor_id');

                            return Cfdi::query()
                                ->whereStamped()
                                ->when($receptorId !== null, fn (Builder $q): Builder => $q->where('receptor_id', $receptorId))
                                ->where(function (Builder $q) use ($search): void {
                                    $q->where('uuid', 'ilike', '%'.$search.'%')
                                        ->orWhere('folio', 'like', '%'.$search.'%');
                                })
                                ->limit(50)
                                ->get()
                                ->mapWithKeys(fn (Cfdi $c): array => [
                                    (string) $c->uuid => 'Folio '.($c->folio ?? '—').' · UUID '.mb_substr((string) $c->uuid, 0, 8).' · $'.$c->total,
                                ])
                                ->all();
                        })
                        ->getOptionLabelUsing(function (?string $value): ?string {
                            if ($value === null) {
                                return null;
                            }

                            $source = Cfdi::query()->where('uuid', $value)->first();

                            return $source !== null
                                ? 'Folio '.($source->folio ?? '—').' · UUID '.mb_substr((string) $source->uuid, 0, 8).' · $'.$source->total
                                : null;
                        })
                        ->afterStateUpdated(function (Set $set, ?string $state): void {
                            if ($state === null) {
                                return;
                            }

                            $source = Cfdi::query()->where('uuid', $state)->first();
                            if ($source === null) {
                                return;
                            }

                            $set('../../receptor_id', $source->receptor_id);
                            $set('../../moneda_clave', $source->moneda_clave);
                        }),
                ]),
        ];
    }
}
