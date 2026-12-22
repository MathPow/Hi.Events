<?php

namespace HiEvents\Services\Application\Handlers\DayLicence;

use HiEvents\Services\Domain\DayLicence\DayLicenceReportService;
use HiEvents\Services\Domain\DayLicence\DTO\DayLicenceSummaryDTO;

class GetDayLicenceSummaryHandler
{
    public function __construct(
        private readonly DayLicenceReportService $reportService,
    )
    {
    }

    public function handle(int $eventId): DayLicenceSummaryDTO
    {
        return $this->reportService->summary($eventId);
    }
}
