<?php

namespace HiEvents\Services\Domain\Product\DTO;

use HiEvents\DataTransferObjects\BaseDataObject;
use Spatie\LaravelData\Attributes\DataCollectionOf;

class ReusedProductDTO extends BaseDataObject
{
    /**
     * @param ReusedPriceDTO[] $prices
     */
    public function __construct(
        public readonly int   $product_id,
        #[DataCollectionOf(ReusedPriceDTO::class)]
        public readonly array $prices,
    )
    {
    }
}
