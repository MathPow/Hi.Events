<?php

namespace HiEvents\DomainObjects\Enums;

enum ProductType
{
    use BaseEnum;

    case TICKET;
    case GENERAL;
    case LICENCE;

    /**
     * @return string[] What an organizer can create: the licence product belongs to the system.
     */
    public static function organizerValues(): array
    {
        return [self::TICKET->name, self::GENERAL->name];
    }
}
