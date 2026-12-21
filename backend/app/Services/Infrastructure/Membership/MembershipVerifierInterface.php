<?php

namespace HiEvents\Services\Infrastructure\Membership;

use HiEvents\Services\Infrastructure\Membership\DTO\MembershipLookupDTO;
use HiEvents\Services\Infrastructure\Membership\DTO\MembershipVerificationResultDTO;

/**
 * Whether a participant holds a valid membership of Athletisme Quebec or of another Athletics
 * Canada branch, which exempts them from the day licence. An implementation never throws: when
 * the federation cannot be reached, the answer is UNVERIFIED.
 */
interface MembershipVerifierInterface
{
    public function verify(MembershipLookupDTO $lookup): MembershipVerificationResultDTO;
}
