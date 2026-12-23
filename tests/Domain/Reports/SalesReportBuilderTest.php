<?php

namespace App\Tests\Domain\Reports;

use App\Domain\Reports\SalesReportBuilder;
use App\Domain\Reports\SalesReportLine;
use App\Domain\Shared\Money;
use PHPUnit\Framework\TestCase;

final class SalesReportBuilderTest extends TestCase
{
    public function testBuildsAReportWithAnExactTotal(): void
    {
        $from = new \DateTimeImmutable('2026-12-01');
        $to = new \DateTimeImmutable('2026-12-31');
        $report = (new SalesReportBuilder())->build($from, $to, [
            new SalesReportLine(1, 2, new Money(2500, 'BOB')),
            new SalesReportLine(2, 1, new Money(500, 'BOB')),
        ]);

        self::assertTrue($report->total()->equals(new Money(3000, 'BOB')));
        self::assertCount(2, $report->lines());
    }
}
