<?php

namespace App\Domain\Orders;

use App\Domain\Catalog\Product;
use App\Domain\Shared\Money;

interface PricingStrategy
{
    public function priceFor(Product $product): Money;
}
