<?php

namespace App\Infrastructure\Persistence\Doctrine;

use App\Domain\Reports\SalesReportLine;
use App\Domain\Reports\SalesReportRepository;
use App\Domain\Shared\Money;
use Doctrine\DBAL\Connection;

final class DoctrineSalesReportRepository implements SalesReportRepository
{
    public function __construct(private readonly Connection $connection)
    {
    }

    public function findConfirmedSales(\DateTimeImmutable $from, \DateTimeImmutable $to): array
    {
        $rows = $this->connection->fetchAllAssociative(
            <<<'SQL'
                SELECT
                    ol.product_id,
                    SUM(ol.quantity) AS quantity,
                    SUM(ol.quantity * ol.unit_price_amount_in_cents) AS revenue,
                    MAX(ol.unit_price_currency) AS currency
                FROM order_lines ol
                INNER JOIN orders o ON o.id = ol.order_id
                WHERE o.status = :status
                  AND o.created_at >= :from
                  AND o.created_at < :to
                GROUP BY ol.product_id
                ORDER BY ol.product_id
                SQL,
            [
                'status' => 'CONFIRMED',
                'from' => $from->format('Y-m-d H:i:s'),
                'to' => $to->format('Y-m-d H:i:s'),
            ],
        );

        return array_map(
            static fn (array $row): SalesReportLine => new SalesReportLine(
                (int) $row['product_id'],
                (int) $row['quantity'],
                new Money((int) $row['revenue'], (string) $row['currency']),
            ),
            $rows,
        );
    }
}
