<?php

namespace HiEvents\Services\Application\Handlers\EventSettings\DTO;

use HiEvents\DataTransferObjects\BaseDataObject;

class SetEventDayLicenceDTO extends BaseDataObject
{
    public function __construct(
        public readonly int  $eventId,
        public readonly int  $accountId,
        public readonly bool $enabled,
    )
    {
    }
}
