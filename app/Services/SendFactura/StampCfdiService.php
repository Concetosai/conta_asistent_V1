<?php

declare(strict_types=1);

namespace App\Services\SendFactura;

use App\Services\SendFactura\DTOs\StampResponse;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

final class StampCfdiService
{
    public function __construct(private readonly SendFacturaClient $client) {}

    public function stamp(string $cfdiXml, string $rfcEmisor, ?string $tipoCfdi = null): StampResponse
    {
        $payload = [
            'cfdiXml'  => $cfdiXml,
            'rfc'      => $rfcEmisor,
            'tipoCFDI' => $tipoCfdi ?? config('sendfactura.tipo_cfdi'),
        ];

        $raw      = $this->client->stamp($payload);
        $response = StampResponse::fromSoap($raw);

        $base = config('sendfactura.storage_path');
        $ts   = now()->format('Ymd_His_u');

        Storage::disk('local')->put("{$base}/requests/{$ts}_request.xml", $cfdiXml);
        Storage::disk('local')->put("{$base}/responses/{$ts}_response.json", json_encode([
            ...$response->toArray(),
            'last_request'  => $this->client->getLastRequest(),
            'last_response' => $this->client->getLastResponse(),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        if (! $response->success) {
            throw new RuntimeException("Timbrado falló: [{$response->code}] {$response->message}");
        }

        return $response;
    }
}
