<?php

declare(strict_types=1);

namespace HiEvents\Http\Actions\Products;

use HiEvents\DomainObjects\EventDomainObject;
use HiEvents\Exceptions\ProductReuseException;
use HiEvents\Http\Actions\BaseAction;
use HiEvents\Http\Request\Product\ReuseProductsRequest;
use HiEvents\Http\ResponseCodes;
use HiEvents\Resources\Product\ProductResource;
use HiEvents\Services\Application\Handlers\Product\DTO\ReuseProductsDTO;
use HiEvents\Services\Application\Handlers\Product\ReuseProductsHandler;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Throwable;

class ReuseProductsAction extends BaseAction
{
    public function __construct(
        private readonly ReuseProductsHandler $reuseProductsHandler,
    )
    {
    }

    /**
     * @throws Throwable
     */
    public function __invoke(int $eventId, ReuseProductsRequest $request): JsonResponse
    {
        $this->isActionAuthorized($eventId, EventDomainObject::class);

        try {
            $products = $this->reuseProductsHandler->handle(ReuseProductsDTO::from([
                'event_id' => $eventId,
                'products' => $request->validated('products'),
            ]));
        } catch (ProductReuseException $exception) {
            throw ValidationException::withMessages([
                'products' => $exception->getMessage(),
            ]);
        }

        return $this->resourceResponse(
            resource: ProductResource::class,
            data: $products,
            statusCode: ResponseCodes::HTTP_CREATED,
        );
    }
}
