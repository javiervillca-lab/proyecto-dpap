<?php

namespace App\Application\Catalog;

use App\Application\Shared\TransactionManager;
use App\Domain\Catalog\Product;
use App\Domain\Catalog\ProductRepository;
use App\Domain\Inventory\InventoryItem;
use App\Domain\Inventory\InventoryRepository;
use App\Domain\Shared\Money;

final class RegisterProductHandler
{
    public function __construct(
        private readonly TransactionManager $transactionManager,
        private readonly ProductRepository $productRepository,
        private readonly InventoryRepository $inventoryRepository,
    ) {
    }

    public function handle(RegisterProductCommand $command): Product
    {
        return $this->transactionManager->transactional(function () use ($command): Product {
            $product = Product::register(
                $command->sku(),
                $command->name(),
                new Money($command->priceInCents(), $command->currency()),
            );
            $this->productRepository->save($product);

            $this->inventoryRepository->save(InventoryItem::create($product->id(), $command->onHand()));

            return $product;
        });
    }
}
