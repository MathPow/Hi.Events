<?php

namespace HiEvents\Repository\Eloquent;

use HiEvents\DomainObjects\TeamDomainObject;
use HiEvents\Models\Team;
use HiEvents\Repository\Interfaces\TeamRepositoryInterface;

/**
 * @extends BaseRepository<TeamDomainObject>
 */
class TeamRepository extends BaseRepository implements TeamRepositoryInterface
{
    protected function getModel(): string
    {
        return Team::class;
    }

    public function getDomainObject(): string
    {
        return TeamDomainObject::class;
    }

    public function lockForUpdate(int $teamId): ?TeamDomainObject
    {
        $model = $this->model->newQuery()->whereKey($teamId)->lockForUpdate()->first();
        $this->resetModel();

        return $this->handleSingleResult($model);
    }
}
