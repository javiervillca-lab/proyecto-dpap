<?php

namespace App\Domain\Orders;

interface OrderState
{
    public function confirm(Order $order): void;

    public function cancel(Order $order): void;
}
