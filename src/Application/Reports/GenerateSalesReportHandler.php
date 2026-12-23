<?php

namespace App\Application\Reports;

use App\Domain\Reports\SalesReport;
use App\Domain\Reports\SalesReportBuilder;
use App\Domain\Reports\SalesReportRepository;

final class GenerateSalesReportHandler
{
    public function __construct(
        private readonly SalesReportRepository $repository,
        private readonly SalesReportBuilder $builder,
    ) {
    }

    public function handle(GenerateSalesReportQuery $query): SalesReport
    {
        $lines = $this->repository->findConfirmedSales($query->from(), $query->to());

        return $this->builder->build($query->from(), $query->to(), $lines);
    }
}
