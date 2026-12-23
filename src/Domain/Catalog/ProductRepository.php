<?php

namespace App\Domain\Catalog;

interface ProductRepository
{
    public function findById(int $id): ?Product;

    /** @param int[] $ids @return Product[] */
    public function findByIds(array $ids): array;

    public function save(Product $product): void;
}
