<?php

namespace HiEvents\Services\Application\Handlers\Team\DTO;

use HiEvents\DomainObjects\AttendeeDomainObject;
use HiEvents\DomainObjects\ProductDomainObject;
use HiEvents\DomainObjects\TeamDomainObject;

class AttendeeTeamDTO
{
    public function __construct(
        public readonly AttendeeDomainObject $attendee,
        public readonly ProductDomainObject  $product,
        public readonly ?TeamDomainObject    $team,
    )
    {
    }
}
