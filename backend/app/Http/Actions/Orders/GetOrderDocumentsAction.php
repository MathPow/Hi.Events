<?php

namespace HiEvents\Http\Actions\Orders;

use HiEvents\DomainObjects\EventDomainObject;
use HiEvents\Http\Actions\BaseAction;
use HiEvents\Repository\Interfaces\DocumentSignatureRepositoryInterface;
use HiEvents\Resources\Document\DocumentSignatureResource;
use Illuminate\Http\JsonResponse;

/**
 * The copies of the organizer's documents for every attendee of an order, with
 * what each one filled in.
 */
class GetOrderDocumentsAction extends BaseAction
{
    public function __construct(
        private readonly DocumentSignatureRepositoryInterface $documentSignatureRepository,
    )
    {
    }

    public function __invoke(int $eventId, int $orderId): JsonResponse
    {
        $this->isActionAuthorized($eventId, EventDomainObject::class);

        return $this->resourceResponse(
            DocumentSignatureResource::class,
            $this->documentSignatureRepository->findWhere([
                'event_id' => $eventId,
                'order_id' => $orderId,
            ])->sortBy(fn($copy) => $copy->getId())->values(),
        );
    }
}
