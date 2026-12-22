<?php

namespace HiEvents\Services\Domain\DayLicence\DTO;

use HiEvents\DataTransferObjects\BaseDataObject;
use HiEvents\DomainObjects\Enums\DayLicenceCategory;
use HiEvents\DomainObjects\Generated\AttendeeDayLicenceDomainObjectAbstract;
use HiEvents\DomainObjects\Status\DayLicenceMembershipStatus;

class DayLicenceAssessmentDTO extends BaseDataObject
{
    public function __construct(
        public DayLicenceCategory         $category,
        public DayLicenceMembershipStatus $membershipStatus,
        public ?string                    $membershipReference,
        public bool                       $isUnderFreeAge,
        public float                      $amount,
        public float                      $tax,
    )
    {
    }

    public function toAttributes(): array
    {
        return [
            AttendeeDayLicenceDomainObjectAbstract::CATEGORY => $this->category->name,
            AttendeeDayLicenceDomainObjectAbstract::MEMBERSHIP_STATUS => $this->membershipStatus->name,
            AttendeeDayLicenceDomainObjectAbstract::MEMBERSHIP_REFERENCE => $this->membershipReference,
            AttendeeDayLicenceDomainObjectAbstract::IS_UNDER_FREE_AGE => $this->isUnderFreeAge,
            AttendeeDayLicenceDomainObjectAbstract::AMOUNT => $this->amount,
            AttendeeDayLicenceDomainObjectAbstract::TAX => $this->tax,
        ];
    }
}
