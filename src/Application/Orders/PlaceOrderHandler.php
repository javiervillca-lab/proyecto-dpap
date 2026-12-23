<?php

namespace App\Application\Orders;

use App\Application\Shared\TransactionManager;
use App\Domain\Catalog\ProductRepository;
use App\Domain\Exception\NotFoundException;
use App\Domain\Inventory\InventoryService;
use App\Domain\Notifications\NotificationFactory;
use App\Domain\Notifications\NotificationSender;
use App\Domain\Orders\Order;
use App\Domain\Orders\OrderFactory;
use App\Domain\Orders\OrderLineDraft;
use App\Domain\Orders\OrderRepository;

final class PlaceOrderHandler
{
    public function __construct(
        private readonly TransactionManager $transactionManager,
        private readonly ProductRepository $productRepository,
        private readonly OrderRepository $orderRepository,
        private readonly OrderFactory $orderFactory,
        private readonly InventoryService $inventoryService,
        private readonly NotificationFactory $notificationFactory,
        private readonly NotificationSender $notificationSender,
    ) {
    }

    public function handle(PlaceOrderCommand $command): Order
    {
        $order = $this->transactionManager->transactional(function () use ($command): Order {
            $productIds = array_map(
                static fn (PlaceOrderLine $line): int => $line->productId(),
                $command->lines(),
            );
            $products = $this->productRepository->findByIds($productIds);
            $productsById = [];

            foreach ($products as $product) {
                $productsById[$product->id()] = $product;
            }

            $drafts = [];
            foreach ($command->lines() as $line) {
                if (!isset($productsById[$line->productId()])) {
                    throw new NotFoundException('Product '.$line->productId().' not found.');
                }
                $drafts[] = new OrderLineDraft($productsById[$line->productId()], $line->quantity());
            }

            $order = $this->orderFactory->create(
                $command->customerId(),
                $command->customerEmail(),
                $drafts,
            );
            $this->inventoryService->reserve($order);
            $order->confirm();
            $this->orderRepository->save($order);

            return $order;
        });

        $this->notificationSender->send($this->notificationFactory->orderPlaced($order));

        return $order;
    }
}
