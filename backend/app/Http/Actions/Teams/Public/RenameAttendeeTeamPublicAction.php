<?php

namespace HiEvents\Http\Actions\Teams\Public;

use HiEvents\Http\Request\Team\TeamNameRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class RenameAttendeeTeamPublicAction extends BaseAttendeeTeamPublicAction
{
    /**
     * @throws ValidationException
     */
    public function __invoke(TeamNameRequest $request, int $eventId, string $attendeeShortId): JsonResponse|Response
    {
        return $this->respond(fn() => $this->handler->rename($eventId, $attendeeShortId, $request->validated('name')), 'name');
    }
}
