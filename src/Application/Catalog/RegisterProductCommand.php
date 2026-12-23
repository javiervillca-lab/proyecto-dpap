<?php

namespace App\Application\Catalog;

final class RegisterProductCommand
{
    public function __construct(
        private readonly string $sku,
        private readonly string $name,
        private readonly int $priceInCents,
        private readonly string $currency,
        private readonly int $onHand,
    ) {
        if ('' === trim($sku) || '' === trim($name)) {
            throw new \InvalidArgumentException('SKU and name cannot be empty.');
        }
        if ($priceInCents < 0 || $onHand < 0) {
            throw new \InvalidArgumentException('Price and stock cannot be negative.');
        }
    }

    public function sku(): string
    {
        return $this->sku;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function priceInCents(): int
    {
        return $this->priceInCents;
    }

    public function currency(): string
    {
        return $this->currency;
    }

    public function onHand(): int
    {
        return $this->onHand;
    }
}
