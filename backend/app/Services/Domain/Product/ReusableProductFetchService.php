<?php

namespace HiEvents\Services\Domain\Product;

use HiEvents\DomainObjects\EventDomainObject;
use HiEvents\DomainObjects\ImageDomainObject;
use HiEvents\DomainObjects\ProductDomainObject;
use HiEvents\DomainObjects\ProductPriceDomainObject;
use HiEvents\DomainObjects\TaxAndFeesDomainObject;
use HiEvents\Repository\Interfaces\EventRepositoryInterface;
use HiEvents\Repository\Interfaces\ProductRepositoryInterface;
use HiEvents\Services\Domain\Product\DTO\ReusableProductDTO;
use Illuminate\Support\Collection;

/**
 * Les produits des autres evenements de l'organisateur, une seule fois chacun : du meme type et du
 * meme nom, c'est le meme produit, et sa version la plus recente compte.
 */
class ReusableProductFetchService
{
    public function __construct(
        private readonly EventRepositoryInterface   $eventRepository,
        private readonly ProductRepositoryInterface $productRepository,
    )
    {
    }

    /**
     * @return Collection<int, ReusableProductDTO>
     */
    public function getReusableProducts(EventDomainObject $event): Collection
    {
        $products = $this->productRepository
            ->loadRelation(ProductPriceDomainObject::class)
            ->loadRelation(TaxAndFeesDomainObject::class)
            ->loadRelation(ImageDomainObject::class)
            ->findReusableProducts(
                organizerId: $event->getOrganizerId(),
                accountId: $event->getAccountId(),
                excludedEventId: $event->getId(),
            );

        if ($products->isEmpty()) {
            return collect();
        }

        $events = $this->eventRepository
            ->findWhereIn('id', $products->map(fn(ProductDomainObject $product) => $product->getEventId())->unique()->values()->all())
            ->keyBy(fn(EventDomainObject $event) => $event->getId());

        return $products
            ->filter(fn(ProductDomainObject $product) => $events->has($product->getEventId())
                && $product->getProductPrices()?->isNotEmpty())
            ->map(fn(ProductDomainObject $product) => new ReusableProductDTO(
                product: $product,
                event: $events->get($product->getEventId()),
            ))
            ->values();
    }
}
