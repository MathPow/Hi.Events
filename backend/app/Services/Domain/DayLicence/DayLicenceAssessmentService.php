<?php

declare(strict_types=1);

namespace HiEvents\Services\Domain\DayLicence;

use HiEvents\DomainObjects\Status\DayLicenceMembershipStatus;
use HiEvents\Services\Domain\DayLicence\DTO\DayLicenceAssessmentDTO;
use HiEvents\Services\Infrastructure\Membership\DTO\MembershipLookupDTO;
use HiEvents\Services\Infrastructure\Membership\DTO\MembershipVerificationResultDTO;
use HiEvents\Services\Infrastructure\Membership\MembershipVerifierInterface;

/**
 * Which day licence one participant needs, and what it costs: their membership, then their age,
 * then the price of their ticket decide.
 */
class DayLicenceAssessmentService
{
    public function __construct(
        private readonly DayLicencePricingService    $pricingService,
        private readonly MembershipVerifierInterface $membershipVerifier,
    )
    {
    }

    /**
     * @param MembershipLookupDTO|null $lookup Null when the participant did not consent to the
     * check, or registers outside the checkout, where members pay the licence too.
     */
    public function assess(?MembershipLookupDTO $lookup, bool $isUnderFreeAge, bool $isFreeRegistration): DayLicenceAssessmentDTO
    {
        $membership = $lookup !== null
            ? $this->membershipVerifier->verify($lookup)
            : new MembershipVerificationResultDTO(DayLicenceMembershipStatus::UNVERIFIED);

        $category = $this->pricingService->category(
            isMember: $membership->isMember(),
            isUnderFreeAge: $isUnderFreeAge,
            isFreeRegistration: $isFreeRegistration,
        );

        return new DayLicenceAssessmentDTO(
            category: $category,
            membershipStatus: $membership->status,
            membershipReference: $membership->reference,
            isUnderFreeAge: $isUnderFreeAge,
            amount: $this->pricingService->unitPrice($category),
            tax: $this->pricingService->unitTax($category),
        );
    }
}
