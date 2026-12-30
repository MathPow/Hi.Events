<?php

namespace HiEvents\Services\Domain\Product\DTO;

use HiEvents\DataTransferObjects\BaseDataObject;

class ReusedPriceDTO extends BaseDataObject
{
    public function __construct(
        public readonly int   $id,
        public readonly float $price,
        /** Null : sans limite. */
        public readonly ?int  $quantity,
    )
    {
    }
}
