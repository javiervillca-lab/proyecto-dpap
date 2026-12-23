<?php

namespace App\Domain\Reports;

use App\Domain\Exception\DomainException;
use App\Domain\Shared\Money;

final class SalesReportBuilder
{
    /** @param SalesReportLine[] $lines */
    public function build(\DateTimeImmutable $from, \DateTimeImmutable $to, array $lines, string $currency = 'BOB'): SalesReport
    {
        $total = Money::zero($currency);

        foreach ($lines as $line) {
            if (!$line instanceof SalesReportLine) {
                throw new \InvalidArgumentException('Invalid sales report line.');
            }
            if ($line->revenue()->currency() !== $currency) {
                throw new DomainException('All report lines must use the same currency.');
            }

            $total = $total->add($line->revenue());
        }

        return new SalesReport($from, $to, $lines, $total);
    }
}
