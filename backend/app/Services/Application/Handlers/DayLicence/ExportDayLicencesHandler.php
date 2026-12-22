<?php

namespace HiEvents\Services\Application\Handlers\DayLicence;

use HiEvents\Repository\Interfaces\EventRepositoryInterface;
use HiEvents\Services\Domain\DayLicence\DayLicenceQuestionService;
use HiEvents\Services\Domain\DayLicence\DayLicenceReportService;
use HiEvents\Services\Domain\DayLicence\DTO\DayLicenceListDTO;

class ExportDayLicencesHandler
{
    public function __construct(
        private readonly DayLicenceReportService   $reportService,
        private readonly DayLicenceQuestionService $questionService,
        private readonly EventRepositoryInterface  $eventRepository,
    )
    {
    }

    public function handle(int $eventId): DayLicenceListDTO
    {
        return new DayLicenceListDTO(
            event: $this->eventRepository->findById($eventId),
            licences: $this->reportService->licences($eventId),
            answers: $this->questionService->answers($eventId),
        );
    }
}
