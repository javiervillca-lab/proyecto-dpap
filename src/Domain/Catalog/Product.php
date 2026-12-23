<?php

namespace App\Domain\Catalog;

use App\Domain\Shared\Money;
use Doctrine\ORM\Mapping\Column;
use Doctrine\ORM\Mapping\Embedded;
use Doctrine\ORM\Mapping\Entity;
use Doctrine\ORM\Mapping\GeneratedValue;
use Doctrine\ORM\Mapping\Id;
use Doctrine\ORM\Mapping\Table;

#[Entity]
#[Table(name: 'products')]
final class Product
{
    #[Id]
    #[GeneratedValue]
    #[Column(type: 'integer')]
    private ?int $id = null;

    #[Column(type: 'string', length: 100, unique: true)]
    private string $sku;

    #[Column(type: 'string', length: 255)]
    private string $name;

    #[Embedded(class: Money::class)]
    private Money $price;

    public function __construct(string $sku, string $name, Money $price)
    {
        $sku = trim($sku);
        $name = trim($name);

        if ('' === $sku) {
            throw new \InvalidArgumentException('SKU cannot be empty.');
        }
        if ('' === $name) {
            throw new \InvalidArgumentException('Product name cannot be empty.');
        }

        $this->sku = $sku;
        $this->name = $name;
        $this->price = $price;
    }

    public static function register(string $sku, string $name, Money $price): self
    {
        return new self($sku, $name, $price);
    }

    public function id(): int
    {
        if (null === $this->id) {
            throw new \LogicException('Product has not been persisted.');
        }

        return $this->id;
    }

    public function sku(): string
    {
        return $this->sku;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function price(): Money
    {
        return $this->price;
    }
}
