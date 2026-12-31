<?php

namespace HiEvents\DomainObjects\Enums;

/**
 * The organizer's default values for new events, by card of its settings.
 */
enum OrganizerDefaultsGroup: string
{
    use BaseEnum;

    case EVENT_DEFAULTS = 'EVENT_DEFAULTS';
    case FEES = 'FEES';
}
