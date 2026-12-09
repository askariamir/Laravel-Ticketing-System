<?php

namespace App\Data;

final readonly class DeliveryResult
{
    public function __construct(public ?int $status, public string $message) {}

    public function successful(): bool
    {
        return $this->status !== null && $this->status >= 200 && $this->status < 300;
    }
}
