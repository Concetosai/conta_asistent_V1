<?php

declare(strict_types=1);

namespace App\Services\SendFactura;

use App\Services\SendFactura\DTOs\CancelResponse;

final class CancelCfdiService
{
    public function __construct(private readonly SendFacturaClient $client) {}

    public function buildArregloUuid(
        string $uuid,
        string $rfcReceptor,
        string $rfcEmisor,
        float|string $total,
        string $motivo,
        string $folioSustitucion = '',
    ): string {
        return implode('|', [
            $uuid,
            $rfcReceptor,
            $rfcEmisor,
            number_format((float) $total, 2, '.', ''),
            $motivo,
            $folioSustitucion,
        ]);
    }

    public function cancel(
        string $rfcEmisor,
        string $arregloUuid,
        string $certCer,
        string $certKey,
        string $keyPass,
        ?string $tipoCfdi = null,
    ): CancelResponse {
        $payload = [
            'rfc_emisor'  => $rfcEmisor,
            'arregloUUID' => $arregloUuid,
            'cert'        => $certCer,
            'key'         => $certKey,
            'keyPass'     => $keyPass,
            'tipoCFDI'    => $tipoCfdi ?? config('sendfactura.tipo_cfdi'),
        ];

        return CancelResponse::fromSoap($this->client->cancel($payload));
    }
}
