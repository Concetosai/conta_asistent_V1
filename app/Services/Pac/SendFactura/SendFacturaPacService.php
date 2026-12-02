<?php

declare(strict_types=1);

namespace App\Services\Pac\SendFactura;

use App\Data\Pac\PacCancelRequest;
use App\Data\Pac\PacCancelResult;
use App\Data\Pac\PacStampRequest;
use App\Data\Pac\PacStampResult;
use App\Data\Pac\PacStatus;
use App\Services\Pac\Contracts\PacServiceInterface;
use App\Services\SendFactura\StampCfdiService;
use DOMDocument;
use RuntimeException;

final class SendFacturaPacService implements PacServiceInterface
{
    public function __construct(
        private readonly StampCfdiService $stampService,
    ) {}

    public function stamp(PacStampRequest $request): PacStampResult
    {
        $response = $this->stampService->stamp(
            cfdiXml: $request->xmlPreSellado,
            rfcEmisor: $this->extractRfcFromXml($request->xmlPreSellado),
            tipoCfdi: 'I',
        );

        if (! $response->success) {
            throw new RuntimeException("Timbrado falló: [{$response->code}] {$response->message}");
        }

        $timbradoData = $this->extractTimbreFiscalData($response->stampedXml);

        return new PacStampResult(
            uuid: $timbradoData['uuid'],
            noCertificadoSat: $timbradoData['noCertificadoSat'],
            fechaTimbrado: $timbradoData['fechaTimbrado'],
            selloSat: $timbradoData['selloSat'],
            rfcProvCertif: $timbradoData['rfcProvCertif'],
            xmlTimbrado: $response->stampedXml,
        );
    }

    public function recoverStamped(PacStampRequest $request): PacStampResult
    {
        return $this->stamp($request);
    }

    public function cancel(PacCancelRequest $request): PacCancelResult
    {
        throw new RuntimeException('Cancelación no implementada aún para SendFactura');
    }

    public function queryStatus(string $uuid): PacStatus
    {
        throw new RuntimeException('Consulta de estatus no implementada aún para SendFactura');
    }

    private function extractRfcFromXml(string $xml): string
    {
        $dom = new DOMDocument();
        $dom->loadXML($xml);
        $emisor = $dom->getElementsByTagName('Emisor')->item(0);
        return $emisor?->getAttribute('Rfc') ?? '';
    }

    private function extractTimbreFiscalData(string $xml): array
    {
        $dom = new DOMDocument();
        $dom->loadXML($xml);
        $timbre = $dom->getElementsByTagName('TimbreFiscalDigital')->item(0);

        return [
            'uuid' => $timbre?->getAttribute('UUID') ?? '',
            'noCertificadoSat' => $timbre?->getAttribute('NoCertificadoSAT') ?? '',
            'fechaTimbrado' => $timbre?->getAttribute('FechaTimbrado') ?? '',
            'selloSat' => $timbre?->getAttribute('SelloSAT') ?? '',
            'rfcProvCertif' => $timbre?->getAttribute('RfcProvCertif') ?? '',
        ];
    }
}
