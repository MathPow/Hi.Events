<?php

declare(strict_types=1);

namespace HiEvents\Http\Actions\Products;

use HiEvents\DomainObjects\EventDomainObject;
use HiEvents\Http\Actions\BaseAction;
use HiEvents\Resources\Product\ReusableProductResource;
use HiEvents\Services\Application\Handlers\Product\GetReusableProductsHandler;
use Illuminate\Http\JsonResponse;

class GetReusableProductsAction extends BaseAction
{
    public function __construct(
        private readonly GetReusableProductsHandler $getReusableProductsHandler,
    )
    {
    }

    public function __invoke(int $eventId): JsonResponse
    {
        $this->isActionAuthorized($eventId, EventDomainObject::class);

        return $this->resourceResponse(
            resource: ReusableProductResource::class,
            data: $this->getReusableProductsHandler->handle($eventId),
        );
    }
}
