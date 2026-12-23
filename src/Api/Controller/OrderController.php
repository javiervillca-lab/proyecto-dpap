<?php

namespace App\Api\Controller;

use App\Api\Request\JsonRequestParser;
use App\Application\Orders\CancelOrderCommand;
use App\Application\Orders\CancelOrderHandler;
use App\Application\Orders\PlaceOrderCommand;
use App\Application\Orders\PlaceOrderHandler;
use App\Application\Orders\PlaceOrderLine;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class OrderController
{
    public function __construct(
        private readonly JsonRequestParser $requestParser,
        private readonly PlaceOrderHandler $placeOrderHandler,
        private readonly CancelOrderHandler $cancelOrderHandler,
    ) {
    }

    #[Route('/api/orders', name: 'api_orders_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = $this->requestParser->parse($request);
        $lines = [];

        foreach ($this->requestParser->requireArray($data, 'lines') as $lineData) {
            if (!is_array($lineData)) {
                throw new \InvalidArgumentException('Each order line must be an object.');
            }

            $lines[] = new PlaceOrderLine(
                $this->requestParser->requireInt($lineData, 'productId'),
                $this->requestParser->requireInt($lineData, 'quantity'),
            );
        }

        $order = $this->placeOrderHandler->handle(new PlaceOrderCommand(
            $this->requestParser->requireString($data, 'customerId'),
            $this->requestParser->requireString($data, 'customerEmail'),
            $lines,
        ));

        return new JsonResponse($this->serializeOrder($order), Response::HTTP_CREATED);
    }

    #[Route('/api/orders/{id}/cancel', name: 'api_orders_cancel', methods: ['POST'])]
    public function cancel(int $id): JsonResponse
    {
        $order = $this->cancelOrderHandler->handle(new CancelOrderCommand($id));

        return new JsonResponse($this->serializeOrder($order));
    }

    /** @return array<string, mixed> */
    private function serializeOrder(\App\Domain\Orders\Order $order): array
    {
        return [
            'id' => $order->id(),
            'customerId' => $order->customerId(),
            'status' => $order->status()->value,
            'totalInCents' => $order->total()->amountInCents(),
            'currency' => $order->total()->currency(),
            'lines' => array_map(
                static fn (\App\Domain\Orders\OrderLine $line): array => [
                    'productId' => $line->productId(),
                    'quantity' => $line->quantity(),
                    'unitPriceInCents' => $line->unitPrice()->amountInCents(),
                ],
                $order->lines(),
            ),
        ];
    }
}
