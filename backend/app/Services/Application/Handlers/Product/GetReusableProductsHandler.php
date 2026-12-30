<?php

declare(strict_types=1);

namespace HiEvents\Services\Application\Handlers\Product;

use HiEvents\Repository\Interfaces\EventRepositoryInterface;
use HiEvents\Services\Domain\Product\DTO\ReusableProductDTO;
use HiEvents\Services\Domain\Product\ReusableProductFetchService;
use Illuminate\Support\Collection;

class GetReusableProductsHandler
{
    public function __construct(
        private readonly EventRepositoryInterface    $eventRepository,
        private readonly ReusableProductFetchService $reusableProductFetchService,
    )
    {
    }

    /**
     * @return Collection<int, ReusableProductDTO>
     */
    public function handle(int $eventId): Collection
    {
        return $this->reusableProductFetchService->getReusableProducts($this->eventRepository->findById($eventId));
    }
}
