<?php

namespace App\Infrastructure\Persistence\Doctrine;

use App\Domain\Catalog\Product;
use App\Domain\Catalog\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;

final class DoctrineProductRepository implements ProductRepository
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    public function findById(int $id): ?Product
    {
        return $this->entityManager->find(Product::class, $id);
    }

    public function findByIds(array $ids): array
    {
        if ([] === $ids) {
            return [];
        }

        return $this->entityManager
            ->createQuery('SELECT p FROM App\Domain\Catalog\Product p WHERE p.id IN (:ids)')
            ->setParameter('ids', array_values(array_unique($ids)))
            ->getResult();
    }

    public function save(Product $product): void
    {
        $this->entityManager->persist($product);
        $this->entityManager->flush();
    }
}
