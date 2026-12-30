<?php

namespace HiEvents\Services\Domain\Product\DTO;

use HiEvents\DataTransferObjects\BaseDataObject;
use HiEvents\DomainObjects\EventDomainObject;
use HiEvents\DomainObjects\ProductDomainObject;

class ReusableProductDTO extends BaseDataObject
{
    public function __construct(
        public readonly ProductDomainObject $product,
        public readonly EventDomainObject   $event,
    )
    {
    }
}
