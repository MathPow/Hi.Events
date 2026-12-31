<?php

namespace HiEvents\Services\Application\Handlers\Event\DTO;

use HiEvents\DataTransferObjects\BaseDataObject;

class ReorderEventGalleryDTO extends BaseDataObject
{
    public function __construct(
        public readonly int   $eventId,
        /** @var int[] Every photo of the gallery, in its new order. */
        public readonly array $imageIds,
    )
    {
    }
}
