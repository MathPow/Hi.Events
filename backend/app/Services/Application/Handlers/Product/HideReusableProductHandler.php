<?php

declare(strict_types=1);

namespace HiEvents\Services\Application\Handlers\Product;

use HiEvents\Repository\Interfaces\EventRepositoryInterface;
use HiEvents\Repository\Interfaces\ProductRepositoryInterface;

class HideReusableProductHandler
{
    public function __construct(
        private readonly EventRepositoryInterface   $eventRepository,
        private readonly ProductRepositoryInterface $productRepository,
    )
    {
    }

    public function handle(int $eventId, int $productId): void
    {
        $event = $this->eventRepository->findById($eventId);

        $this->productRepository->hideFromReuse(
            productId: $productId,
            organizerId: $event->getOrganizerId(),
            accountId: $event->getAccountId(),
        );
    }
}
