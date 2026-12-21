<?php

namespace HiEvents\DomainObjects\Enums;

/**
 * Why a participant's day licence costs what it costs. A MEMBER is exempt and gets no licence
 * line; the two free categories still show in the cart, at zero.
 */
enum DayLicenceCategory
{
    use BaseEnum;

    case STANDARD;
    case UNDER_FREE_AGE;
    case FREE_REGISTRATION;
    case MEMBER;

    public function isCharged(): bool
    {
        return $this === self::STANDARD;
    }

    public function hasLicenceLine(): bool
    {
        return $this !== self::MEMBER;
    }
}
