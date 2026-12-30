<?php

declare(strict_types=1);

namespace HiEvents\Services\Application\Handlers\Product;

use HiEvents\DomainObjects\ProductDomainObject;
use HiEvents\Exceptions\ProductReuseException;
use HiEvents\Repository\Interfaces\EventRepositoryInterface;
use HiEvents\Services\Application\Handlers\Product\DTO\ReuseProductsDTO;
use HiEvents\Services\Domain\Product\ReuseProductsService;
use Illuminate\Support\Collection;
use Throwable;

class ReuseProductsHandler
{
    public function __construct(
        private readonly EventRepositoryInterface $eventRepository,
        private readonly ReuseProductsService     $reuseProductsService,
    )
    {
    }

    /**
     * @return Collection<int, ProductDomainObject>
     * @throws ProductReuseException
     * @throws Throwable
     */
    public function handle(ReuseProductsDTO $data): Collection
    {
        return $this->reuseProductsService->reuseProducts(
            event: $this->eventRepository->findById($data->event_id),
            reusedProducts: collect($data->products),
        );
    }
}
