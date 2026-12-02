<?php

declare(strict_types=1);

namespace App\Services\SendFactura\DTOs;

final readonly class CancelResponse
{
    public function __construct(
        public bool $success,
        public ?string $code,
        public ?string $message,
        public mixed $raw = null,
    ) {}

    public static function fromSoap(object $raw): self
    {
        return new self(
            success: (bool) ($raw->success ?? false),
            code:    $raw->code ?? null,
            message: $raw->message ?? null,
            raw:     $raw,
        );
    }
}
