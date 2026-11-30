<?php

namespace HiEvents\Http\Actions\Teams\Public;

use HiEvents\Http\Request\Team\TeamLegRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class SetAttendeeTeamLegPublicAction extends BaseAttendeeTeamPublicAction
{
    /**
     * @throws ValidationException
     */
    public function __invoke(TeamLegRequest $request, int $eventId, string $attendeeShortId): JsonResponse|Response
    {
        return $this->respond(fn() => $this->handler->setLeg($eventId, $attendeeShortId, (int)$request->validated('leg')), 'leg');
    }
}
