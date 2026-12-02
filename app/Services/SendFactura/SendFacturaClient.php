<?php

declare(strict_types=1);

namespace App\Services\SendFactura;

use RuntimeException;
use SoapClient;
use SoapFault;

final class SendFacturaClient
{
    private SoapClient $client;

    public function __construct(
        string $wsdl,
        private readonly array $credentials,
    ) {
        $this->client = new SoapClient(storage_path('app/Timbrado40.wsdl'), [
            'trace'              => true,
            'exceptions'         => true,
            'cache_wsdl'         => WSDL_CACHE_NONE,
            'connection_timeout' => 60,
            'stream_context'     => stream_context_create([
                'ssl' => [
                    'verify_peer'      => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true,
                ],
            ]),
        ]);
    }

    public function stamp(array $payload): object
    {
        try {
            return $this->client->stampCfdi(array_merge($this->credentials, $payload));
        } catch (SoapFault $e) {
            throw new RuntimeException("SOAP stampCfdi falló: {$e->getMessage()}", 0, $e);
        }
    }

    public function cancel(array $payload): object
    {
        try {
            return $this->client->Cancel(array_merge($this->credentials, $payload));
        } catch (SoapFault $e) {
            throw new RuntimeException("SOAP Cancel falló: {$e->getMessage()}", 0, $e);
        }
    }

    public function getLastRequest(): ?string
    {
        return $this->client->__getLastRequest();
    }

    public function getLastResponse(): ?string
    {
        return $this->client->__getLastResponse();
    }
}
