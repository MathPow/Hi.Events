<?php

namespace HiEvents\DomainObjects\Enums;

/**
 * Les fonctionnalites encore en essai: un superadmin les ouvre compte par compte
 * (Admin → compte). Sur dev, toutes sont ouvertes a tous (config features.all).
 */
enum AccountFeature
{
    use BaseEnum;

    case COURSES;
    case LIVE_TRACKING;
}
