<?php

namespace HiEvents\Http\Actions\Teams;

use HiEvents\DomainObjects\EventDomainObject;
use HiEvents\Http\Actions\BaseAction;
use HiEvents\Resources\Team\TeamResource;
use HiEvents\Services\Application\Handlers\Team\EventTeamsHandler;
use Illuminate\Http\JsonResponse;

class GetEventTeamsAction extends BaseAction
{
    public function __construct(private readonly EventTeamsHandler $handler)
    {
    }

    public function __invoke(int $eventId): JsonResponse
    {
        $this->isActionAuthorized($eventId, EventDomainObject::class);

        return $this->resourceResponse(TeamResource::class, $this->handler->forEvent($eventId));
    }
}
