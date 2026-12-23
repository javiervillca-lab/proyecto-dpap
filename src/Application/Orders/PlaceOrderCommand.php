<?php

namespace App\Application\Orders;

final class PlaceOrderCommand
{
    /** @param PlaceOrderLine[] $lines */
    public function __construct(
        private readonly string $customerId,
        private readonly string $customerEmail,
        private readonly array $lines,
    ) {
        if ('' === trim($customerId) || !filter_var($customerEmail, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Customer id and email are invalid.');
        }
        if ([] === $lines) {
            throw new \InvalidArgumentException('An order must contain at least one line.');
        }
    }

    public function customerId(): string
    {
        return $this->customerId;
    }

    public function customerEmail(): string
    {
        return $this->customerEmail;
    }

    /** @return PlaceOrderLine[] */
    public function lines(): array
    {
        return $this->lines;
    }
}
