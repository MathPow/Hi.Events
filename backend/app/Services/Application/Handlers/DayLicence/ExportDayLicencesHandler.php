<?php

namespace HiEvents\Services\Application\Handlers\DayLicence;

use HiEvents\DomainObjects\AttendeeDayLicenceDomainObject;
use HiEvents\Services\Domain\DayLicence\DayLicenceReportService;
use Illuminate\Support\Collection;

class ExportDayLicencesHandler
{
    public function __construct(
        private readonly DayLicenceReportService $reportService,
    )
    {
    }

    /**
     * @return Collection<int, AttendeeDayLicenceDomainObject>
     */
    public function handle(int $eventId): Collection
    {
        return $this->reportService->licences($eventId);
    }
}
