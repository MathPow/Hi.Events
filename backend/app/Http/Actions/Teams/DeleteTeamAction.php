<?php

namespace HiEvents\Http\Actions\Teams;

use HiEvents\DomainObjects\EventDomainObject;
use HiEvents\Http\Actions\BaseAction;
use HiEvents\Services\Application\Handlers\Team\EventTeamsHandler;
use Illuminate\Http\Response;
use Symfony\Component\Routing\Exception\ResourceNotFoundException;

class DeleteTeamAction extends BaseAction
{
    public function __construct(private readonly EventTeamsHandler $handler)
    {
    }

    public function __invoke(int $eventId, int $teamId): Response
    {
        $this->isActionAuthorized($eventId, EventDomainObject::class);

        try {
            $this->handler->delete($eventId, $teamId);
        } catch (ResourceNotFoundException) {
            return $this->notFoundResponse();
        }

        return $this->deletedResponse();
    }
}
