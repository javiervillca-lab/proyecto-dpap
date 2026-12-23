<?php

namespace App\Domain\Orders;

use App\Domain\Exception\DomainException;

final class OrderFactory
{
    public function __construct(private readonly PricingStrategy $pricingStrategy)
    {
    }

    /** @param OrderLineDraft[] $drafts */
    public function create(string $customerId, string $customerEmail, array $drafts): Order
    {
        if ([] === $drafts) {
            throw new DomainException('An order must contain at least one line.');
        }

        $lines = [];
        $productIds = [];

        foreach ($drafts as $draft) {
            if (!$draft instanceof OrderLineDraft) {
                throw new \InvalidArgumentException('Invalid order line draft.');
            }

            $productId = $draft->product()->id();
            if (isset($productIds[$productId])) {
                throw new DomainException('A product can appear only once in an order.');
            }

            $productIds[$productId] = true;
            $lines[] = new OrderLine(
                $productId,
                $draft->quantity(),
                $this->pricingStrategy->priceFor($draft->product()),
            );
        }

        return new Order($customerId, $customerEmail, $lines);
    }
}
