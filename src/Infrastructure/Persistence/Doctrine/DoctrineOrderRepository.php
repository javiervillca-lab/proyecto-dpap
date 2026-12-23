<?php

namespace App\Infrastructure\Persistence\Doctrine;

use App\Domain\Orders\Order;
use App\Domain\Orders\OrderRepository;
use Doctrine\ORM\EntityManagerInterface;

final class DoctrineOrderRepository implements OrderRepository
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    public function findById(int $id): ?Order
    {
        return $this->entityManager->find(Order::class, $id);
    }

    public function save(Order $order): void
    {
        $this->entityManager->persist($order);
        $this->entityManager->flush();
    }
}
