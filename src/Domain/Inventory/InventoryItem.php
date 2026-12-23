<?php

namespace App\Domain\Inventory;

use App\Domain\Exception\DomainException;
use Doctrine\ORM\Mapping\Column;
use Doctrine\ORM\Mapping\Entity;
use Doctrine\ORM\Mapping\GeneratedValue;
use Doctrine\ORM\Mapping\Id;
use Doctrine\ORM\Mapping\Table;

#[Entity]
#[Table(name: 'inventory_items')]
final class InventoryItem
{
    #[Id]
    #[GeneratedValue]
    #[Column(type: 'integer')]
    private ?int $id = null;

    #[Column(name: 'product_id', type: 'integer', unique: true)]
    private int $productId;

    #[Column(name: 'on_hand', type: 'integer')]
    private int $onHand;

    #[Column(type: 'integer')]
    private int $reserved;

    public function __construct(int $productId, int $onHand, int $reserved = 0)
    {
        if ($productId <= 0) {
            throw new \InvalidArgumentException('Product id must be positive.');
        }
        if ($onHand < 0 || $reserved < 0 || $reserved > $onHand) {
            throw new DomainException('Invalid inventory quantities.');
        }

        $this->productId = $productId;
        $this->onHand = $onHand;
        $this->reserved = $reserved;
    }

    public static function create(int $productId, int $onHand): self
    {
        return new self($productId, $onHand);
    }

    public function id(): int
    {
        if (null === $this->id) {
            throw new \LogicException('Inventory item has not been persisted.');
        }

        return $this->id;
    }

    public function productId(): int
    {
        return $this->productId;
    }

    public function onHand(): int
    {
        return $this->onHand;
    }

    public function reserved(): int
    {
        return $this->reserved;
    }

    public function available(): int
    {
        return $this->onHand - $this->reserved;
    }

    public function reserve(int $quantity): void
    {
        if ($quantity <= 0) {
            throw new \InvalidArgumentException('Quantity must be positive.');
        }
        if ($quantity > $this->available()) {
            throw new DomainException('Insufficient inventory.');
        }

        $this->reserved += $quantity;
    }

    public function release(int $quantity): void
    {
        if ($quantity <= 0) {
            throw new \InvalidArgumentException('Quantity must be positive.');
        }
        if ($quantity > $this->reserved) {
            throw new DomainException('Cannot release more inventory than reserved.');
        }

        $this->reserved -= $quantity;
    }
}
