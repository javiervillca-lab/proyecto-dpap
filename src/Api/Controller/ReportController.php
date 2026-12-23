<?php

namespace App\Api\Controller;

use App\Application\Reports\GenerateSalesReportHandler;
use App\Application\Reports\GenerateSalesReportQuery;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class ReportController
{
    public function __construct(private readonly GenerateSalesReportHandler $handler)
    {
    }

    #[Route('/api/reports/sales', name: 'api_reports_sales', methods: ['GET'])]
    public function sales(Request $request): JsonResponse
    {
        $from = $this->parseDate($request->query->getString('from'));
        $to = $this->parseDate($request->query->getString('to'))->setTime(23, 59, 59);

        $report = $this->handler->handle(new GenerateSalesReportQuery($from, $to));

        return new JsonResponse([
            'from' => $report->from()->format('Y-m-d'),
            'to' => $report->to()->format('Y-m-d'),
            'totalInCents' => $report->total()->amountInCents(),
            'currency' => $report->total()->currency(),
            'lines' => array_map(
                static fn (\App\Domain\Reports\SalesReportLine $line): array => [
                    'productId' => $line->productId(),
                    'quantity' => $line->quantity(),
                    'revenueInCents' => $line->revenue()->amountInCents(),
                ],
                $report->lines(),
            ),
        ]);
    }

    private function parseDate(string $value): \DateTimeImmutable
    {
        if ('' === $value) {
            throw new \InvalidArgumentException('The from and to query parameters are required.');
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value, new \DateTimeZone('UTC'));
        if (false === $date || $date->format('Y-m-d') !== $value) {
            throw new \InvalidArgumentException('Dates must use the Y-m-d format.');
        }

        return $date;
    }
}
