<?php

namespace HiEvents\DomainObjects\Enums;

enum TeamType: string
{
    use BaseEnum;

    // Chacun court sa course, sous le nom de l'équipe.
    case TEAM = 'TEAM';
    // Un segment par membre.
    case RELAY = 'RELAY';
}
