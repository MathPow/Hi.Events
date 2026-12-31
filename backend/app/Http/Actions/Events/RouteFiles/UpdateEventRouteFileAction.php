<?php

namespace HiEvents\Http\Actions\Events\RouteFiles;

use HiEvents\DomainObjects\Enums\AccountFeature;
use HiEvents\DomainObjects\EventDomainObject;
use HiEvents\Http\Actions\BaseAction;
use HiEvents\Resources\Event\RouteFile\EventRouteFileResource;
use HiEvents\Services\Application\Handlers\Event\RouteFile\DTO\UpdateEventRouteFileDTO;
use HiEvents\Services\Application\Handlers\Event\RouteFile\UpdateEventRouteFileHandler;
use HiEvents\Services\Domain\Event\RouteFile\EventRouteFileService;
use HiEvents\Services\Domain\Account\AccountFeatureService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class UpdateEventRouteFileAction extends BaseAction
{
    public function __construct(
        private readonly UpdateEventRouteFileHandler $handler,
        private readonly AccountFeatureService $accountFeatureService,
    )
    {
    }

    /**
     * @throws ValidationException
     */
    public function __invoke(Request $request, int $eventId, int $routeFileId): JsonResponse
    {
        $this->isActionAuthorized($eventId, EventDomainObject::class);
        $this->accountFeatureService->assertEnabledForAccount($this->getAuthenticatedAccountId(), AccountFeature::COURSES);

        $validated = $this->validate($request, [
            'label' => 'required|string|max:' . EventRouteFileService::LABEL_MAX_LENGTH,
        ]);

        return $this->resourceResponse(EventRouteFileResource::class, $this->handler->handle(new UpdateEventRouteFileDTO(
            eventId: $eventId,
            routeFileId: $routeFileId,
            label: $validated['label'],
        )));
    }
}
