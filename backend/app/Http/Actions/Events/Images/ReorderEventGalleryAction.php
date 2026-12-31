<?php

namespace HiEvents\Http\Actions\Events\Images;

use HiEvents\DomainObjects\EventDomainObject;
use HiEvents\Exceptions\InvalidGalleryOrderException;
use HiEvents\Http\Actions\BaseAction;
use HiEvents\Services\Application\Handlers\Event\DTO\ReorderEventGalleryDTO;
use HiEvents\Services\Application\Handlers\Event\ReorderEventGalleryHandler;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Throwable;

class ReorderEventGalleryAction extends BaseAction
{
    public function __construct(private readonly ReorderEventGalleryHandler $handler)
    {
    }

    /**
     * @throws ValidationException|Throwable
     */
    public function __invoke(Request $request, int $eventId): Response
    {
        $this->isActionAuthorized($eventId, EventDomainObject::class);

        $validated = $this->validate($request, [
            'image_ids' => 'present|array|max:100',
            'image_ids.*' => 'integer|distinct',
        ]);

        try {
            $this->handler->handle(new ReorderEventGalleryDTO(
                eventId: $eventId,
                imageIds: $validated['image_ids'],
            ));
        } catch (InvalidGalleryOrderException $exception) {
            throw ValidationException::withMessages(['image_ids' => $exception->getMessage()]);
        }

        return $this->noContentResponse();
    }
}
