<?php

namespace App\Domain\Inventory;

use App\Domain\Exception\NotFoundException;
use App\Domain\Orders\Order;

final class InventoryService
{
    public function __construct(private readonly InventoryRepository $repository)
    {
    }

    public function reserve(Order $order): void
    {
        foreach ($order->lines() as $line) {
            $item = $this->repository->findForUpdateByProductId($line->productId());
            if (null === $item) {
                throw new NotFoundException('Inventory item not found for product '.$line->productId().'.');
            }

            $item->reserve($line->quantity());
            $this->repository->save($item);
        }
    }

    public function release(Order $order): void
    {
        foreach ($order->lines() as $line) {
            $item = $this->repository->findForUpdateByProductId($line->productId());
            if (null === $item) {
                throw new NotFoundException('Inventory item not found for product '.$line->productId().'.');
            }

            $item->release($line->quantity());
            $this->repository->save($item);
        }
    }
}
