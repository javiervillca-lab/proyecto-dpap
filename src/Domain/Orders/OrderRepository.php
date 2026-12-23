<?php

namespace App\Domain\Orders;

interface OrderRepository
{
    public function findById(int $id): ?Order;

    public function save(Order $order): void;
}
