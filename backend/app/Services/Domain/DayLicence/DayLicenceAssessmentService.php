<?php

declare(strict_types=1);

namespace HiEvents\Services\Domain\DayLicence;

use HiEvents\DomainObjects\AttendeeDomainObject;
use HiEvents\Services\Domain\DayLicence\DTO\DayLicenceAssessmentDTO;
use HiEvents\Services\Infrastructure\Membership\DTO\MembershipLookupDTO;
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

    public function assess(
        AttendeeDomainObject $attendee,
        ?string              $dateOfBirth,
        bool                 $isUnderFreeAge,
        bool                 $isFreeRegistration,
    ): DayLicenceAssessmentDTO
    {
        $membership = $this->membershipVerifier->verify(new MembershipLookupDTO(
            firstName: $attendee->getFirstName(),
            lastName: $attendee->getLastName(),
            email: $attendee->getEmail(),
            dateOfBirth: $dateOfBirth,
        ));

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
