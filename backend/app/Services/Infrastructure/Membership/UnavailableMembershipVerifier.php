<?php

namespace HiEvents\Services\Infrastructure\Membership;

use HiEvents\DomainObjects\Status\DayLicenceMembershipStatus;
use HiEvents\Services\Infrastructure\Membership\DTO\MembershipLookupDTO;
use HiEvents\Services\Infrastructure\Membership\DTO\MembershipVerificationResultDTO;

/**
 * Until the federation's membership API is connected, nobody is confirmed as a member:
 * a membership is never taken on the participant's word.
 */
class UnavailableMembershipVerifier implements MembershipVerifierInterface
{
    public function verify(MembershipLookupDTO $lookup): MembershipVerificationResultDTO
    {
        return new MembershipVerificationResultDTO(DayLicenceMembershipStatus::UNVERIFIED);
    }
}
