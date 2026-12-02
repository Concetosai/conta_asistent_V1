<?php

declare(strict_types=1);

namespace App\Services\SendFactura\DTOs;

final readonly class StampResponse
{
    public function __construct(
        public bool $success,
        public ?string $uuid,
        public ?string $code,
        public ?string $message,
        public ?string $stampedXml,
        public ?string $trid,
    ) {}

    public static function fromSoap(object $raw): self
    {
        return new self(
            success:    (bool) ($raw->success ?? false),
            uuid:       $raw->uuid ?? null,
            code:       $raw->code ?? null,
            message:    $raw->message ?? null,
            stampedXml: $raw->stampedXml ?? null,
            trid:       $raw->trid ?? null,
        );
    }

    public function toArray(): array
    {
        return [
            'success'    => $this->success,
            'uuid'       => $this->uuid,
            'code'       => $this->code,
            'message'    => $this->message,
            'stampedXml' => $this->stampedXml,
            'trid'       => $this->trid,
        ];
    }
}
