<?php

namespace HiEvents\Repository\DTO;

use HiEvents\DataTransferObjects\BaseDataObject;

class RecentTicketSalesDTO extends BaseDataObject
{
    public function __construct(
        public readonly int $event_id,
        public readonly int $product_id,
        public readonly int $quantity,
        // People (by email), not orders
        public readonly int $buyers,
        // Of the quantity, what was sold since the later of the two dates
        public readonly int $latest_quantity,
    )
    {
    }
}
