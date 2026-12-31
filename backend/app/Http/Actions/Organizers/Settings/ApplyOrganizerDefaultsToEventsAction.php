<?php

namespace HiEvents\Http\Actions\Organizers\Settings;

use HiEvents\DomainObjects\Enums\OrganizerDefaultsGroup;
use HiEvents\DomainObjects\OrganizerDomainObject;
use HiEvents\Http\Actions\BaseAction;
use HiEvents\Services\Application\Handlers\Organizer\DTO\ApplyOrganizerDefaultsToEventsDTO;
use HiEvents\Services\Application\Handlers\Organizer\Settings\ApplyOrganizerDefaultsToEventsHandler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Throwable;

class ApplyOrganizerDefaultsToEventsAction extends BaseAction
{
    public function __construct(
        private readonly ApplyOrganizerDefaultsToEventsHandler $handler,
    )
    {
    }

    /**
     * @throws Throwable
     */
    public function __invoke(Request $request, int $organizerId): JsonResponse
    {
        $this->isActionAuthorized($organizerId, OrganizerDomainObject::class);

        $data = $this->validate($request, [
            'group' => ['required', Rule::enum(OrganizerDefaultsGroup::class)],
        ]);

        $updatedCount = $this->handler->handle(new ApplyOrganizerDefaultsToEventsDTO(
            organizerId: $organizerId,
            group: OrganizerDefaultsGroup::from($data['group']),
        ));

        return $this->jsonResponse(['updated_count' => $updatedCount], wrapInData: true);
    }
}
