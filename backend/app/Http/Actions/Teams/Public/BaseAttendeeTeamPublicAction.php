<?php

namespace HiEvents\Http\Actions\Teams\Public;

use Closure;
use HiEvents\Exceptions\TeamMembershipException;
use HiEvents\Http\Actions\BaseAction;
use HiEvents\Resources\Team\TeamPublicPresenter;
use HiEvents\Services\Application\Handlers\Team\AttendeeTeamPublicHandler;
use HiEvents\Services\Application\Handlers\Team\DTO\AttendeeTeamDTO;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Routing\Exception\ResourceNotFoundException;

/**
 * « Mon équipe » on the ticket: every action answers with the participant's team as it now is.
 */
abstract class BaseAttendeeTeamPublicAction extends BaseAction
{
    public function __construct(protected readonly AttendeeTeamPublicHandler $handler)
    {
    }

    /**
     * @param Closure(): AttendeeTeamDTO $action
     * @throws ValidationException
     */
    protected function respond(Closure $action, string $errorField = 'team'): JsonResponse|Response
    {
        try {
            $result = $action();
        } catch (ResourceNotFoundException) {
            return $this->notFoundResponse();
        } catch (TeamMembershipException $exception) {
            throw ValidationException::withMessages([$errorField => $exception->getMessage()]);
        }

        return $this->jsonResponse(TeamPublicPresenter::forAttendee($result), wrapInData: true);
    }
}
