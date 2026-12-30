<?php

namespace HiEvents\Services\Application\Handlers\Product\DTO;

use HiEvents\DataTransferObjects\BaseDataObject;
use HiEvents\Services\Domain\Product\DTO\ReusedProductDTO;
use Spatie\LaravelData\Attributes\DataCollectionOf;

class ReuseProductsDTO extends BaseDataObject
{
    /**
     * @param ReusedProductDTO[] $products
     */
    public function __construct(
        public readonly int   $event_id,
        #[DataCollectionOf(ReusedProductDTO::class)]
        public readonly array $products,
    )
    {
    }
}
