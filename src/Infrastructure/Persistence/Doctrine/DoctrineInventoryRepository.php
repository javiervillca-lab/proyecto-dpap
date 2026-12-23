<?php

namespace App\Infrastructure\Persistence\Doctrine;

use App\Domain\Inventory\InventoryItem;
use App\Domain\Inventory\InventoryRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

final class DoctrineInventoryRepository implements InventoryRepository
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    public function findForUpdateByProductId(int $productId): ?InventoryItem
    {
        return $this->entityManager
            ->createQuery(
                'SELECT i FROM App\Domain\Inventory\InventoryItem i WHERE i.productId = :productId',
            )
            ->setParameter('productId', $productId)
            ->setMaxResults(1)
            ->setLockMode(LockMode::PESSIMISTIC_WRITE)
            ->getOneOrNullResult();
    }

    public function save(InventoryItem $item): void
    {
        $this->entityManager->persist($item);
        $this->entityManager->flush();
    }
}
