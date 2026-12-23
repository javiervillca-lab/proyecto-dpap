<?php

namespace App\Tests\Domain\Shared;

use App\Domain\Shared\Money;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    public function testAddsAndMultipliesExactAmounts(): void
    {
        $money = new Money(1250, 'bob');

        self::assertTrue($money->add(new Money(250, 'BOB'))->equals(new Money(1500, 'BOB')));
        self::assertTrue($money->multiply(3)->equals(new Money(3750, 'BOB')));
    }

    public function testRejectsDifferentCurrencies(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new Money(100, 'BOB'))->add(new Money(100, 'USD'));
    }
}
