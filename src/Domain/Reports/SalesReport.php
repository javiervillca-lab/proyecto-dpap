<?php

namespace App\Domain\Reports;

use App\Domain\Exception\DomainException;
use App\Domain\Shared\Money;

final class SalesReport
{
    /** @param SalesReportLine[] $lines */
    public function __construct(
        private readonly \DateTimeImmutable $from,
        private readonly \DateTimeImmutable $to,
        private readonly array $lines,
        private readonly Money $total,
    ) {
        if ($from > $to) {
            throw new DomainException('The report start date cannot be after the end date.');
        }

        foreach ($lines as $line) {
            if (!$line instanceof SalesReportLine) {
                throw new \InvalidArgumentException('Invalid sales report line.');
            }
            if ($line->revenue()->currency() !== $total->currency()) {
                throw new DomainException('Invalid sales report currency.');
            }
        }
    }

    public function from(): \DateTimeImmutable
    {
        return $this->from;
    }

    public function to(): \DateTimeImmutable
    {
        return $this->to;
    }

    /** @return SalesReportLine[] */
    public function lines(): array
    {
        return $this->lines;
    }

    public function total(): Money
    {
        return $this->total;
    }
}
