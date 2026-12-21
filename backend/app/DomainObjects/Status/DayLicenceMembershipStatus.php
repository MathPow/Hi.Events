<?php

namespace HiEvents\DomainObjects\Status;

use HiEvents\DomainObjects\Enums\BaseEnum;

enum DayLicenceMembershipStatus
{
    use BaseEnum;

    case MEMBER;
    case NOT_MEMBER;
    case UNVERIFIED;
}
