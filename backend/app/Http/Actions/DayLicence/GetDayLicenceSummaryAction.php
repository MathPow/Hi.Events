<?php

namespace HiEvents\Http\Actions\DayLicence;

use HiEvents\DomainObjects\EventDomainObject;
use HiEvents\Http\Actions\BaseAction;
use HiEvents\Resources\DayLicence\DayLicenceSummaryResource;
use HiEvents\Services\Application\Handlers\DayLicence\GetDayLicenceSummaryHandler;
use Illuminate\Http\JsonResponse;

class GetDayLicenceSummaryAction extends BaseAction
{
    public function __construct(
        private readonly GetDayLicenceSummaryHandler $handler,
    )
    {
    }

    public function __invoke(int $eventId): JsonResponse
    {
        $this->isActionAuthorized($eventId, EventDomainObject::class);

        return $this->resourceResponse(DayLicenceSummaryResource::class, $this->handler->handle($eventId));
    }
}
