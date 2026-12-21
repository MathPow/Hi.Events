<?php

namespace HiEvents\Repository\Eloquent;

use HiEvents\DomainObjects\AttendeeDayLicenceDomainObject;
use HiEvents\Models\AttendeeDayLicence;
use HiEvents\Repository\Interfaces\AttendeeDayLicenceRepositoryInterface;

/**
 * @extends BaseRepository<AttendeeDayLicenceDomainObject>
 */
class AttendeeDayLicenceRepository extends BaseRepository implements AttendeeDayLicenceRepositoryInterface
{
    protected function getModel(): string
    {
        return AttendeeDayLicence::class;
    }

    public function getDomainObject(): string
    {
        return AttendeeDayLicenceDomainObject::class;
    }
}
