<?php

namespace App\Domain\Reports;

interface SalesReportRepository
{
    /** @return SalesReportLine[] */
    public function findConfirmedSales(\DateTimeImmutable $from, \DateTimeImmutable $to): array;
}
