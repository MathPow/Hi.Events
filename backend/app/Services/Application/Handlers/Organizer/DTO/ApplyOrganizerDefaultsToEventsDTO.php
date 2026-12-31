<?php

namespace HiEvents\Services\Application\Handlers\Organizer\DTO;

use HiEvents\DataTransferObjects\BaseDataObject;
use HiEvents\DomainObjects\Enums\OrganizerDefaultsGroup;

class ApplyOrganizerDefaultsToEventsDTO extends BaseDataObject
{
    public function __construct(
        public readonly int                    $organizerId,
        public readonly OrganizerDefaultsGroup $group,
    )
    {
    }
}
