<?php

namespace App\DTO;

final readonly class ProviderResult
{
    public function __construct(
        public string $providerMessageId,
        public bool $delivered = true,
    ) {
    }
}
