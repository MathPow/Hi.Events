<?php

namespace HiEvents\Http\Actions\Teams\Public;

use HiEvents\Http\Request\Team\JoinTeamRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class JoinAttendeeTeamPublicAction extends BaseAttendeeTeamPublicAction
{
    /**
     * @throws ValidationException
     */
    public function __invoke(JoinTeamRequest $request, int $eventId, string $attendeeShortId): JsonResponse|Response
    {
        return $this->respond(fn() => $this->handler->join($eventId, $attendeeShortId, $request->validated('invite_code')), 'invite_code');
    }
}
