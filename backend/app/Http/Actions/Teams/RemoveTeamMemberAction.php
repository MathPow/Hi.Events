<?php

namespace HiEvents\Http\Actions\Teams;

use HiEvents\DomainObjects\EventDomainObject;
use HiEvents\Exceptions\TeamMembershipException;
use HiEvents\Http\Actions\BaseAction;
use HiEvents\Services\Application\Handlers\Team\EventTeamsHandler;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Routing\Exception\ResourceNotFoundException;

class RemoveTeamMemberAction extends BaseAction
{
    public function __construct(private readonly EventTeamsHandler $handler)
    {
    }

    /**
     * @throws ValidationException
     */
    public function __invoke(int $eventId, int $teamId, int $attendeeId): Response
    {
        $this->isActionAuthorized($eventId, EventDomainObject::class);

        try {
            $this->handler->removeMember($eventId, $teamId, $attendeeId);
        } catch (ResourceNotFoundException) {
            return $this->notFoundResponse();
        } catch (TeamMembershipException $exception) {
            throw ValidationException::withMessages(['team' => $exception->getMessage()]);
        }

        return $this->deletedResponse();
    }
}
