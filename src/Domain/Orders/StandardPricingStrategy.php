<?php

namespace App\Domain\Orders;

use App\Domain\Catalog\Product;
use App\Domain\Shared\Money;

final class StandardPricingStrategy implements PricingStrategy
{
    public function priceFor(Product $product): Money
    {
        return $product->price();
    }
}
