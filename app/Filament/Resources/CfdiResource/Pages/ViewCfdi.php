<?php

declare(strict_types=1);

namespace App\Filament\Resources\CfdiResource\Pages;

use App\Enums\CfdiStatus;
use App\Filament\Resources\CfdiResource;
use App\Models\Cfdi;
use DOMDocument;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Override;

final class ViewCfdi extends ViewRecord
{
    #[Override]
    protected static string $resource = CfdiResource::class;

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Estado del CFDI')
                    ->schema([
                        TextEntry::make('status')
                            ->label('Estado')
                            ->badge(),
                        TextEntry::make('uuid')
                            ->label('UUID')
                            ->copyable()
                            ->copyMessage('UUID copiado al portapapeles'),
                        TextEntry::make('folio')
                            ->label('Folio'),
                        TextEntry::make('fecha')
                            ->label('Fecha')
                            ->dateTime('d/m/Y H:i'),
                        TextEntry::make('fecha_timbrado')
                            ->label('Fecha de timbrado')
                            ->dateTime('d/m/Y H:i'),
                        TextEntry::make('no_certificado_sat')
                            ->label('No. certificado SAT'),
                    ])
                    ->columns(2),
                Section::make('Totales')
                    ->schema([
                        TextEntry::make('subtotal')->label('Subtotal')->money('MXN'),
                        TextEntry::make('descuento')->label('Descuento')->money('MXN'),
                        TextEntry::make('total_traslados')->label('Total traslados')->money('MXN'),
                        TextEntry::make('total_retenciones')->label('Total retenciones')->money('MXN'),
                        TextEntry::make('total')->label('Total')->money('MXN'),
                    ])
                    ->columns(3),
            ]);
    }

    #[Override]
    protected function getHeaderActions(): array
    {
        return [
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
                ->label('Descargar XML timbrado')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->visible(fn (Cfdi $record): bool => $record->status === CfdiStatus::Stamped && ! empty($record->xml_stamped))
                ->action(function (Cfdi $record) {
                    return response()->streamDownload(function () use ($record) {
                        // Formatear el XML para que sea legible
                        $dom = new DOMDocument('1.0', 'utf-8');
                        $dom->preserveWhiteSpace = false;
                        $dom->formatOutput = true;
                        $dom->loadXML($record->xml_stamped);
                        echo $dom->saveXML();
                    }, "CFDI_{$record->uuid}.xml", [
                        'Content-Type' => 'application/xml',
                    ]);
                }),
        ];
    }
}
