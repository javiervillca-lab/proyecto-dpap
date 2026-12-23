<?php

namespace App\Application\Reports;

use App\Domain\Exception\DomainException;

final class GenerateSalesReportQuery
{
    public function __construct(
        private readonly \DateTimeImmutable $from,
        private readonly \DateTimeImmutable $to,
    ) {
        if ($from > $to) {
            throw new DomainException('Report start date cannot be after end date.');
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
}
