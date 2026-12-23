<?php

namespace App\Application\Orders;

use App\Application\Shared\TransactionManager;
use App\Domain\Exception\NotFoundException;
use App\Domain\Inventory\InventoryService;
use App\Domain\Notifications\NotificationFactory;
use App\Domain\Notifications\NotificationSender;
use App\Domain\Orders\Order;
use App\Domain\Orders\OrderRepository;

final class CancelOrderHandler
{
    public function __construct(
        private readonly TransactionManager $transactionManager,
        private readonly OrderRepository $orderRepository,
        private readonly InventoryService $inventoryService,
        private readonly NotificationFactory $notificationFactory,
        private readonly NotificationSender $notificationSender,
    ) {
    }

    public function handle(CancelOrderCommand $command): Order
    {
        $order = $this->transactionManager->transactional(function () use ($command): Order {
            $order = $this->orderRepository->findById($command->orderId());
            if (null === $order) {
                throw new NotFoundException('Order '.$command->orderId().' not found.');
            }

            $order->cancel();
            $this->inventoryService->release($order);
            $this->orderRepository->save($order);

            return $order;
        });

        $this->notificationSender->send($this->notificationFactory->orderCancelled($order));

        return $order;
    }
}
