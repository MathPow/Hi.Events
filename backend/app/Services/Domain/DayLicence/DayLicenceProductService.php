<?php

declare(strict_types=1);

namespace HiEvents\Services\Domain\DayLicence;

use HiEvents\DomainObjects\Enums\DayLicenceCategory;
use HiEvents\DomainObjects\Enums\ProductPriceType;
use HiEvents\DomainObjects\Enums\ProductType;
use HiEvents\DomainObjects\Generated\ProductDomainObjectAbstract;
use HiEvents\DomainObjects\Generated\ProductPriceDomainObjectAbstract;
use HiEvents\DomainObjects\ProductDomainObject;
use HiEvents\DomainObjects\ProductPriceDomainObject;
use HiEvents\Repository\Interfaces\ProductPriceRepositoryInterface;
use HiEvents\Repository\Interfaces\ProductRepositoryInterface;

/**
 * The product that carries an event's day licences in a cart: one per event, owned by the system.
 * It sits in no category, so no product list shows it, and has two prices: charged and free.
 */
class DayLicenceProductService
{
    public function __construct(
        private readonly ProductRepositoryInterface      $productRepository,
        private readonly ProductPriceRepositoryInterface $productPriceRepository,
        private readonly DayLicencePricingService        $pricingService,
    )
    {
    }

    public function findForEvent(int $eventId): ?ProductDomainObject
    {
        return $this->productRepository
            ->loadRelation(ProductPriceDomainObject::class)
            ->findFirstWhere([
                ProductDomainObjectAbstract::EVENT_ID => $eventId,
                ProductDomainObjectAbstract::PRODUCT_TYPE => ProductType::LICENCE->name,
            ]);
    }

    public function ensureForEvent(int $eventId): ProductDomainObject
    {
        $existing = $this->findForEvent($eventId);

        if ($existing !== null) {
            return $existing;
        }

        $product = $this->productRepository->create([
            ProductDomainObjectAbstract::EVENT_ID => $eventId,
            ProductDomainObjectAbstract::TITLE => __('AQ/AC Daily License (Liability and Accident Insurance included)'),
            ProductDomainObjectAbstract::TYPE => ProductPriceType::TIERED->name,
            ProductDomainObjectAbstract::PRODUCT_TYPE => ProductType::LICENCE->name,
            ProductDomainObjectAbstract::ORDER => 0,
            ProductDomainObjectAbstract::IS_HIDDEN => true,
        ]);

        foreach ([DayLicenceCategory::STANDARD, DayLicenceCategory::FREE_REGISTRATION] as $order => $category) {
            $this->productPriceRepository->create([
                ProductPriceDomainObjectAbstract::PRODUCT_ID => $product->getId(),
                ProductPriceDomainObjectAbstract::PRICE => $this->pricingService->unitPrice($category),
                ProductPriceDomainObjectAbstract::LABEL => $category->isCharged() ? __('Paid licence') : __('Free licence'),
                ProductPriceDomainObjectAbstract::ORDER => $order + 1,
            ]);
        }

        return $this->findForEvent($eventId);
    }

    public function priceId(ProductDomainObject $product, bool $charged): ?int
    {
        return $product->getProductPrices()
            ?->first(fn(ProductPriceDomainObject $price) => ($price->getPrice() > 0) === $charged)
            ?->getId();
    }
}
