<?php

namespace HiEvents\Services\Domain\Waitlist\DTO;

use HiEvents\DataTransferObjects\BaseDataObject;

class ReleasedProductDTO extends BaseDataObject
{
    public function __construct(
        public readonly int $eventId,
        public readonly int $productId,
    )
    {
    }
}
