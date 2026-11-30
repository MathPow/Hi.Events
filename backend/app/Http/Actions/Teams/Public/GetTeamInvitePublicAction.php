<?php

namespace HiEvents\Http\Actions\Teams\Public;

use HiEvents\Http\Actions\BaseAction;
use HiEvents\Resources\Team\TeamPublicPresenter;
use HiEvents\Services\Application\Handlers\Team\TeamInvitePublicHandler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Symfony\Component\Routing\Exception\ResourceNotFoundException;

class GetTeamInvitePublicAction extends BaseAction
{
    public function __construct(private readonly TeamInvitePublicHandler $handler)
    {
    }

    public function __invoke(int $eventId, string $inviteCode): JsonResponse|Response
    {
        try {
            ['team' => $team, 'event' => $event] = $this->handler->handle($eventId, $inviteCode);
        } catch (ResourceNotFoundException) {
            return $this->notFoundResponse();
        }

        return $this->jsonResponse(TeamPublicPresenter::invite($team, $event), wrapInData: true);
    }
}
