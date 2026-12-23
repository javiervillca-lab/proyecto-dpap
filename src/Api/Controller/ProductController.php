<?php

namespace App\Api\Controller;

use App\Api\Request\JsonRequestParser;
use App\Application\Catalog\RegisterProductCommand;
use App\Application\Catalog\RegisterProductHandler;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ProductController
{
    public function __construct(
        private readonly JsonRequestParser $requestParser,
        private readonly RegisterProductHandler $registerProductHandler,
    ) {
    }

    #[Route('/api/products', name: 'api_products_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = $this->requestParser->parse($request);
        $product = $this->registerProductHandler->handle(new RegisterProductCommand(
            $this->requestParser->requireString($data, 'sku'),
            $this->requestParser->requireString($data, 'name'),
            $this->requestParser->requireInt($data, 'priceInCents'),
            $this->requestParser->requireString($data, 'currency'),
            $this->requestParser->requireInt($data, 'onHand'),
        ));

        return new JsonResponse([
            'id' => $product->id(),
            'sku' => $product->sku(),
            'name' => $product->name(),
            'priceInCents' => $product->price()->amountInCents(),
            'currency' => $product->price()->currency(),
        ], Response::HTTP_CREATED);
    }
}
