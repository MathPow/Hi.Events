<?php

namespace HiEvents\Services\Infrastructure\Membership\DTO;

use HiEvents\DataTransferObjects\BaseDataObject;
use HiEvents\DomainObjects\Status\DayLicenceMembershipStatus;

class MembershipVerificationResultDTO extends BaseDataObject
{
    public function __construct(
        public readonly DayLicenceMembershipStatus $status,
        public readonly ?string                    $reference = null,
    )
    {
    }

    public function isMember(): bool
    {
        return $this->status === DayLicenceMembershipStatus::MEMBER;
    }
}
