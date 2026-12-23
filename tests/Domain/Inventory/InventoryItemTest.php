<?php

namespace App\Tests\Domain\Inventory;

use App\Domain\Exception\DomainException;
use App\Domain\Inventory\InventoryItem;
use PHPUnit\Framework\TestCase;

final class InventoryItemTest extends TestCase
{
    public function testReservesAndReleasesStock(): void
    {
        $item = InventoryItem::create(1, 5);

        $item->reserve(3);
        self::assertSame(2, $item->available());

        $item->release(2);
        self::assertSame(4, $item->available());
        self::assertSame(1, $item->reserved());
    }

    public function testRejectsReservationBeyondAvailableStock(): void
    {
        $item = InventoryItem::create(1, 2);

        $this->expectException(DomainException::class);
        $item->reserve(3);
    }
}
