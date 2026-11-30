<?php

namespace HiEvents\Http\Actions\Teams;

use HiEvents\DomainObjects\EventDomainObject;
use HiEvents\Exceptions\TeamMembershipException;
use HiEvents\Http\Actions\BaseAction;
use HiEvents\Http\Request\Team\TeamNameRequest;
use HiEvents\Resources\Team\TeamResource;
use HiEvents\Services\Application\Handlers\Team\EventTeamsHandler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Routing\Exception\ResourceNotFoundException;

class UpdateTeamAction extends BaseAction
{
    public function __construct(private readonly EventTeamsHandler $handler)
    {
    }

    /**
     * @throws ValidationException
     */
    public function __invoke(TeamNameRequest $request, int $eventId, int $teamId): JsonResponse|Response
    {
        $this->isActionAuthorized($eventId, EventDomainObject::class);

        try {
            $team = $this->handler->rename($eventId, $teamId, $request->validated('name'));
        } catch (ResourceNotFoundException) {
            return $this->notFoundResponse();
        } catch (TeamMembershipException $exception) {
            throw ValidationException::withMessages(['name' => $exception->getMessage()]);
        }

        return $this->resourceResponse(TeamResource::class, $team);
    }
}
