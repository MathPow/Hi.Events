<?php

namespace HiEvents\Services\Domain\DayLicence\DTO;

use HiEvents\DataTransferObjects\BaseDataObject;
use HiEvents\DomainObjects\EventDomainObject;
use Illuminate\Support\Collection;

class DayLicenceListDTO extends BaseDataObject
{
    public function __construct(
        public EventDomainObject $event,
        public Collection        $licences,
        /** By attendee ID, then by question preset key. */
        public array             $answers,
    )
    {
    }
}
