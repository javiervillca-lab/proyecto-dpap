<?php

namespace App\Domain\Orders;

use App\Domain\Exception\DomainException;
use App\Domain\Shared\Money;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping\Column;
use Doctrine\ORM\Mapping\Entity;
use Doctrine\ORM\Mapping\GeneratedValue;
use Doctrine\ORM\Mapping\Id;
use Doctrine\ORM\Mapping\OneToMany;
use Doctrine\ORM\Mapping\Table;

#[Entity]
#[Table(name: 'orders')]
final class Order
{
    #[Id]
    #[GeneratedValue]
    #[Column(type: 'integer')]
    private ?int $id = null;

    #[Column(name: 'customer_id', type: 'string', length: 100)]
    private string $customerId;

    #[Column(name: 'customer_email', type: 'string', length: 255)]
    private string $customerEmail;

    #[Column(type: 'string', enumType: OrderStatus::class)]
    private OrderStatus $status;

    #[Column(name: 'created_at', type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    /** @var Collection<int, OrderLine> */
    #[OneToMany(targetEntity: OrderLine::class, mappedBy: 'order', cascade: ['persist'], orphanRemoval: true)]
    private Collection $lines;

    /** @param OrderLine[] $lines */
    public function __construct(
        string $customerId,
        string $customerEmail,
        array $lines,
        ?\DateTimeImmutable $createdAt = null,
    ) {
        if ('' === trim($customerId)) {
            throw new \InvalidArgumentException('Customer id cannot be empty.');
        }
        if (!filter_var($customerEmail, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Customer email is invalid.');
        }
        if ([] === $lines) {
            throw new DomainException('An order must contain at least one line.');
        }

        $this->customerId = trim($customerId);
        $this->customerEmail = trim($customerEmail);
        $this->status = OrderStatus::PENDING;
        $this->createdAt = $createdAt ?? new \DateTimeImmutable();
        $this->lines = new ArrayCollection();

        foreach ($lines as $line) {
            $this->addLine($line);
        }
    }

    public function id(): int
    {
        if (null === $this->id) {
            throw new \LogicException('Order has not been persisted.');
        }

        return $this->id;
    }

    public function customerId(): string
    {
        return $this->customerId;
    }

    public function customerEmail(): string
    {
        return $this->customerEmail;
    }

    public function status(): OrderStatus
    {
        return $this->status;
    }

    public function createdAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    /** @return OrderLine[] */
    public function lines(): array
    {
        return array_values($this->lines->toArray());
    }

    public function total(): Money
    {
        $total = Money::zero($this->lines->first()->unitPrice()->currency());

        foreach ($this->lines as $line) {
            $total = $total->add($line->subtotal());
        }

        return $total;
    }

    public function confirm(): void
    {
        OrderStateFactory::forStatus($this->status)->confirm($this);
    }

    public function cancel(): void
    {
        OrderStateFactory::forStatus($this->status)->cancel($this);
    }

    public function markConfirmed(): void
    {
        if (OrderStatus::PENDING !== $this->status) {
            throw new DomainException('Only pending orders can be confirmed.');
        }

        $this->status = OrderStatus::CONFIRMED;
    }

    public function markCancelled(): void
    {
        if (OrderStatus::CANCELLED === $this->status) {
            throw new DomainException('A cancelled order cannot be cancelled again.');
        }

        $this->status = OrderStatus::CANCELLED;
    }

    private function addLine(OrderLine $line): void
    {
        foreach ($this->lines as $existingLine) {
            if ($existingLine->productId() === $line->productId()) {
                throw new DomainException('A product can appear only once in an order.');
            }
        }

        $line->assignTo($this);
        $this->lines->add($line);
    }
}
