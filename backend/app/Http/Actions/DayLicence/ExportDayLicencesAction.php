<?php

namespace HiEvents\Http\Actions\DayLicence;

use HiEvents\DomainObjects\EventDomainObject;
use HiEvents\Exports\DayLicencesExport;
use HiEvents\Http\Actions\BaseAction;
use HiEvents\Services\Application\Handlers\DayLicence\ExportDayLicencesHandler;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExportDayLicencesAction extends BaseAction
{
    public function __construct(
        private readonly ExportDayLicencesHandler $handler,
        private readonly DayLicencesExport        $export,
    )
    {
    }

    public function __invoke(int $eventId): BinaryFileResponse
    {
        $this->isActionAuthorized($eventId, EventDomainObject::class);

        return Excel::download(
            $this->export->withData($this->handler->handle($eventId)),
            'licences-journalieres.csv',
            ExcelFormat::CSV,
        );
    }
}
