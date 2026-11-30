<?php

namespace HiEvents\Repository\Interfaces;

use HiEvents\DomainObjects\TeamDomainObject;

/**
 * @extends RepositoryInterface<TeamDomainObject>
 */
interface TeamRepositoryInterface extends RepositoryInterface
{
    /** Locks the team's row until the end of the transaction, so two people can't take its last spot. */
    public function lockForUpdate(int $teamId): ?TeamDomainObject;
}
