<?php

namespace HiEvents\Http\Actions\EventSettings;

use HiEvents\DomainObjects\EventDomainObject;
use HiEvents\Exceptions\DayLicenceNotAvailableException;
use HiEvents\Http\Actions\BaseAction;
use HiEvents\Resources\Event\EventSettingsResource;
use HiEvents\Services\Application\Handlers\EventSettings\DTO\SetEventDayLicenceDTO;
use HiEvents\Services\Application\Handlers\EventSettings\SetEventDayLicenceHandler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Throwable;

class SetEventDayLicenceAction extends BaseAction
{
    public function __construct(
        private readonly SetEventDayLicenceHandler $handler,
    )
    {
    }

    /**
     * @throws Throwable
     */
    public function __invoke(Request $request, int $eventId): JsonResponse
    {
        $this->isActionAuthorized($eventId, EventDomainObject::class);

        $validated = $request->validate(['enabled' => 'required|boolean']);

        try {
            $settings = $this->handler->handle(new SetEventDayLicenceDTO(
                eventId: $eventId,
                accountId: $this->getAuthenticatedAccountId(),
                enabled: (bool)$validated['enabled'],
            ));
        } catch (DayLicenceNotAvailableException $exception) {
            throw ValidationException::withMessages(['enabled' => $exception->getMessage()]);
        }

        return $this->resourceResponse(EventSettingsResource::class, $settings);
    }
}
