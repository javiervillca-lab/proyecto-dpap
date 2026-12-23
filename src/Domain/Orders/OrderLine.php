<?php

namespace App\Domain\Orders;

use App\Domain\Shared\Money;
use Doctrine\ORM\Mapping\Column;
use Doctrine\ORM\Mapping\Embedded;
use Doctrine\ORM\Mapping\Entity;
use Doctrine\ORM\Mapping\GeneratedValue;
use Doctrine\ORM\Mapping\Id;
use Doctrine\ORM\Mapping\JoinColumn;
use Doctrine\ORM\Mapping\ManyToOne;
use Doctrine\ORM\Mapping\Table;

#[Entity]
#[Table(name: 'order_lines')]
final class OrderLine
{
    #[Id]
    #[GeneratedValue]
    #[Column(type: 'integer')]
    private ?int $id = null;

    #[ManyToOne(targetEntity: Order::class, inversedBy: 'lines')]
    #[JoinColumn(name: 'order_id', nullable: false)]
    private Order $order;

    #[Column(name: 'product_id', type: 'integer')]
    private int $productId;

    #[Column(type: 'integer')]
    private int $quantity;

    #[Embedded(class: Money::class)]
    private Money $unitPrice;

    public function __construct(int $productId, int $quantity, Money $unitPrice)
    {
        if ($productId <= 0) {
            throw new \InvalidArgumentException('Product id must be positive.');
        }
        if ($quantity <= 0) {
            throw new \InvalidArgumentException('Quantity must be positive.');
        }

        $this->productId = $productId;
        $this->quantity = $quantity;
        $this->unitPrice = $unitPrice;
    }

    public function assignTo(Order $order): void
    {
        $this->order = $order;
    }

    public function id(): int
    {
        if (null === $this->id) {
            throw new \LogicException('Order line has not been persisted.');
        }

        return $this->id;
    }

    public function productId(): int
    {
        return $this->productId;
    }

    public function quantity(): int
    {
        return $this->quantity;
    }

    public function unitPrice(): Money
    {
        return $this->unitPrice;
    }

    public function subtotal(): Money
    {
        return $this->unitPrice->multiply($this->quantity);
    }
}
