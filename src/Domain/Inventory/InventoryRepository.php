<?php

namespace App\Domain\Inventory;

interface InventoryRepository
{
    public function findForUpdateByProductId(int $productId): ?InventoryItem;

    public function save(InventoryItem $item): void;
}
