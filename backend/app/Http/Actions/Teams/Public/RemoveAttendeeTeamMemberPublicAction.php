<?php

namespace HiEvents\Http\Actions\Teams\Public;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class RemoveAttendeeTeamMemberPublicAction extends BaseAttendeeTeamPublicAction
{
    /**
     * @throws ValidationException
     */
    public function __invoke(int $eventId, string $attendeeShortId, int $memberId): JsonResponse|Response
    {
        return $this->respond(fn() => $this->handler->removeMember($eventId, $attendeeShortId, $memberId));
    }
}
