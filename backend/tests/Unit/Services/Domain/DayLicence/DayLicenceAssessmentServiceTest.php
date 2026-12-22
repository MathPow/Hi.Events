<?php

namespace Tests\Unit\Services\Domain\DayLicence;

use HiEvents\DomainObjects\Enums\DayLicenceCategory;
use HiEvents\DomainObjects\Status\DayLicenceMembershipStatus;
use HiEvents\Services\Domain\DayLicence\DayLicenceAssessmentService;
use HiEvents\Services\Domain\DayLicence\DayLicencePricingService;
use HiEvents\Services\Infrastructure\Membership\DTO\MembershipLookupDTO;
use HiEvents\Services\Infrastructure\Membership\DTO\MembershipVerificationResultDTO;
use HiEvents\Services\Infrastructure\Membership\MembershipVerifierInterface;
use Mockery;
use Tests\TestCase;

class DayLicenceAssessmentServiceTest extends TestCase
{
    public function testAConfirmedMemberIsExempt(): void
    {
        $verifier = Mockery::mock(MembershipVerifierInterface::class);
        $verifier->shouldReceive('verify')->once()
            ->andReturn(new MembershipVerificationResultDTO(DayLicenceMembershipStatus::MEMBER, 'AQ-1'));

        $assessment = $this->service($verifier)->assess(
            new MembershipLookupDTO('Marie', 'Tremblay', '1990-01-01'), false, false,
        );

        $this->assertSame(DayLicenceCategory::MEMBER, $assessment->category);
        $this->assertSame('AQ-1', $assessment->membershipReference);
        $this->assertSame(0.0, $assessment->amount);
    }

    public function testWithoutConsentNothingIsSharedAndTheLicenceIsCharged(): void
    {
        $verifier = Mockery::mock(MembershipVerifierInterface::class);
        $verifier->shouldNotReceive('verify');

        $assessment = $this->service($verifier)->assess(null, false, false);

        $this->assertSame(DayLicenceCategory::STANDARD, $assessment->category);
        $this->assertSame(5.0, $assessment->amount);
    }

    private function service(MembershipVerifierInterface $verifier): DayLicenceAssessmentService
    {
        return new DayLicenceAssessmentService(new DayLicencePricingService(config()), $verifier);
    }
}
