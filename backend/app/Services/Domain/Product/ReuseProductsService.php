<?php

namespace HiEvents\Services\Domain\Product;

use HiEvents\DomainObjects\Enums\ProductPriceType;
use HiEvents\DomainObjects\EventDomainObject;
use HiEvents\DomainObjects\OrganizerSettingDomainObject;
use HiEvents\DomainObjects\ProductCategoryDomainObject;
use HiEvents\DomainObjects\ProductDomainObject;
use HiEvents\DomainObjects\ProductPriceDomainObject;
use HiEvents\DomainObjects\TaxAndFeesDomainObject;
use HiEvents\Exceptions\ProductReuseException;
use HiEvents\Repository\Interfaces\ImageRepositoryInterface;
use HiEvents\Repository\Interfaces\OrganizerSettingsRepositoryInterface;
use HiEvents\Repository\Interfaces\ProductCategoryRepositoryInterface;
use HiEvents\Services\Domain\Product\DTO\ReusableProductDTO;
use HiEvents\Services\Domain\Product\DTO\ReusedPriceDTO;
use HiEvents\Services\Domain\Product\DTO\ReusedProductDTO;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Collection;
use Throwable;

/**
 * Remet d'anciens produits dans un evenement : des copies, avec le prix et la quantite de cette
 * fois-ci. Les ventes, les dates de vente et les dossards repartent a neuf.
 */
class ReuseProductsService
{
    public function __construct(
        private readonly ReusableProductFetchService          $reusableProductFetchService,
        private readonly CreateProductService                 $createProductService,
        private readonly ProductCategoryRepositoryInterface   $productCategoryRepository,
        private readonly OrganizerSettingsRepositoryInterface $organizerSettingsRepository,
        private readonly ImageRepositoryInterface             $imageRepository,
        private readonly DatabaseManager                      $databaseManager,
    )
    {
    }

    /**
     * @param Collection<int, ReusedProductDTO> $reusedProducts
     * @return Collection<int, ProductDomainObject>
     * @throws ProductReuseException
     * @throws Throwable
     */
    public function reuseProducts(EventDomainObject $event, Collection $reusedProducts): Collection
    {
        $reusable = $this->reusableProductFetchService
            ->getReusableProducts($event)
            ->keyBy(fn(ReusableProductDTO $item) => $item->product->getId());

        /** @var ProductCategoryDomainObject|null $category */
        $category = $this->productCategoryRepository
            ->findWhere(['event_id' => $event->getId()])
            ->sortBy(fn(ProductCategoryDomainObject $category) => $category->getOrder())
            ->first();

        if ($category === null) {
            throw new ProductReuseException(__('You must select a product category.'));
        }

        $isCharity = $this->isRegisteredCharity($event->getOrganizerId());

        return $this->databaseManager->transaction(fn() => $reusedProducts->map(
            function (ReusedProductDTO $reused) use ($reusable, $event, $category, $isCharity) {
                $source = $reusable->get($reused->product_id)?->product;

                if ($source === null) {
                    throw new ProductReuseException(__('This product is no longer in your past products. Refresh the page and try again.'));
                }

                if (!$isCharity && $source->getType() === ProductPriceType::DONATION->name) {
                    throw new ProductReuseException(
                        __('Add your charity registration number in the organizer settings before creating a donation product.')
                    );
                }

                $copy = $this->createProductService->createProduct(
                    product: $this->copyProduct($source, $reused, $event->getId(), $category->getId(), $isCharity),
                    accountId: $event->getAccountId(),
                    taxAndFeeIds: $source->getTaxAndFees()
                        ?->filter(fn(TaxAndFeesDomainObject $tax) => $tax->getIsActive())
                        ->map(fn(TaxAndFeesDomainObject $tax) => $tax->getId())
                        ->values()
                        ->all(),
                );

                $this->copyImage($source, $copy);

                return $copy;
            }
        ));
    }

    /**
     * @throws ProductReuseException
     */
    private function copyProduct(
        ProductDomainObject $source,
        ReusedProductDTO    $reused,
        int                 $eventId,
        int                 $categoryId,
        bool                $isCharity,
    ): ProductDomainObject
    {
        $prices = $this->copyPrices($source, $reused);
        $price = $prices->first()->getPrice();
        $charityAmount = $source->getCharityAmount();
        $depositAmount = $source->getDepositAmount();

        return (new ProductDomainObject())
            ->setEventId($eventId)
            ->setProductCategoryId($categoryId)
            ->setTitle($source->getTitle())
            ->setDescription($source->getDescription())
            ->setType($source->getType())
            ->setProductType($source->getProductType())
            ->setSaleStartDate(null)
            ->setSaleEndDate(null)
            ->setMaxPerOrder($source->getMaxPerOrder())
            ->setMinPerOrder($source->getMinPerOrder())
            ->setIsHidden(false)
            ->setStartCollapsed($source->getStartCollapsed())
            ->setHideBeforeSaleStartDate($source->getHideBeforeSaleStartDate())
            ->setHideAfterSaleEndDate($source->getHideAfterSaleEndDate())
            ->setHideWhenSoldOut($source->getHideWhenSoldOut())
            ->setShowQuantityRemaining($source->getShowQuantityRemaining())
            ->setIsHiddenWithoutPromoCode($source->getIsHiddenWithoutPromoCode())
            ->setIsHighlighted($source->getIsHighlighted())
            ->setHighlightMessage($source->getHighlightMessage())
            ->setWaitlistEnabled($source->getWaitlistEnabled())
            ->setCharityAmount($isCharity && $charityAmount <= $price ? $charityAmount : null)
            ->setDepositAmount($depositAmount < $price ? $depositAmount : null)
            ->setOptionHeading($source->getOptionHeading())
            ->setTeamType($source->getTeamType())
            ->setTeamSize($source->getTeamSize())
            ->setProductPrices($prices);
    }

    /**
     * @return Collection<int, ProductPriceDomainObject>
     * @throws ProductReuseException
     */
    private function copyPrices(ProductDomainObject $source, ReusedProductDTO $reused): Collection
    {
        $reusedPrices = collect($reused->prices)->keyBy(fn(ReusedPriceDTO $price) => $price->id);
        $firstPriceId = $source->getProductPrices()->first()->getId();

        return $source->getProductPrices()->values()->map(
            function (ProductPriceDomainObject $sourcePrice) use ($source, $reusedPrices, $firstPriceId) {
                /** @var ReusedPriceDTO|null $price */
                $price = $reusedPrices->get($sourcePrice->getId());

                if ($price === null) {
                    throw new ProductReuseException(__('Enter a price and a quantity for each option of :product.', [
                        'product' => $source->getTitle(),
                    ]));
                }

                return (new ProductPriceDomainObject())
                    ->setLabel($sourcePrice->getLabel())
                    ->setIsHidden($sourcePrice->getIsHidden())
                    ->setInitialQuantityAvailable($price->quantity)
                    ->setPrice(match ($source->getType()) {
                        ProductPriceType::FREE->name => 0.00,
                        ProductPriceType::SIZED->name => $reusedPrices->get($firstPriceId)?->price ?? $price->price,
                        default => $price->price,
                    });
            }
        );
    }

    private function copyImage(ProductDomainObject $source, ProductDomainObject $copy): void
    {
        $image = $source->getImage();

        if ($image === null) {
            return;
        }

        $this->imageRepository->create([
            'account_id' => $image->getAccountId(),
            'entity_id' => $copy->getId(),
            'entity_type' => ProductDomainObject::class,
            'type' => $image->getType(),
            'disk' => $image->getDisk(),
            'path' => $image->getPath(),
            'filename' => $image->getFileName(),
            'size' => $image->getSize(),
            'mime_type' => $image->getMimeType(),
            'width' => $image->getWidth(),
            'height' => $image->getHeight(),
            'avg_colour' => $image->getAvgColour(),
            'lqip_base64' => $image->getLqipBase64(),
        ]);
    }

    private function isRegisteredCharity(int $organizerId): bool
    {
        /** @var OrganizerSettingDomainObject|null $settings */
        $settings = $this->organizerSettingsRepository->findFirstWhere(['organizer_id' => $organizerId]);

        return trim((string)$settings?->getCharityRegistrationNumber()) !== '';
    }
}
