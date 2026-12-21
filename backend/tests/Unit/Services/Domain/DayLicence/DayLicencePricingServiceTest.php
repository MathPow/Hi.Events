<?php

namespace Tests\Unit\Services\Domain\DayLicence;

use HiEvents\DomainObjects\Enums\DayLicenceCategory;
use HiEvents\Services\Domain\DayLicence\DayLicencePricingService;
use Tests\TestCase;

class DayLicencePricingServiceTest extends TestCase
{
    private DayLicencePricingService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new DayLicencePricingService(config());
    }

    public function testAMemberIsExemptWhateverElseApplies(): void
    {
        $this->assertSame(DayLicenceCategory::MEMBER, $this->service->category(true, true, true));
        $this->assertFalse(DayLicenceCategory::MEMBER->hasLicenceLine());
    }

    public function testAChildAndAFreeRegistrationGetTheLicenceAtZero(): void
    {
        $this->assertSame(DayLicenceCategory::UNDER_FREE_AGE, $this->service->category(false, true, false));
        $this->assertSame(DayLicenceCategory::FREE_REGISTRATION, $this->service->category(false, false, true));
        $this->assertSame(0.0, $this->service->unitPrice(DayLicenceCategory::UNDER_FREE_AGE));
        $this->assertSame(0.0, $this->service->unitTax(DayLicenceCategory::FREE_REGISTRATION));
        $this->assertSame([], $this->service->taxRollup(DayLicenceCategory::FREE_REGISTRATION, 3));
    }

    public function testEveryoneElsePaysFiveDollarsPlusGstAndQst(): void
    {
        $this->assertSame(DayLicenceCategory::STANDARD, $this->service->category(false, false, false));
        $this->assertSame(5.0, $this->service->unitPrice());
        $this->assertSame(0.75, $this->service->unitTax());
    }

    public function testALineOfSeveralLicencesIsTheSumOfEachParticipantsTaxes(): void
    {
        $rollup = $this->service->taxRollup(DayLicenceCategory::STANDARD, 3);

        $this->assertSame(['TPS', 'TVQ'], array_column($rollup['taxes'], 'name'));
        $this->assertSame([0.75, 1.5], array_column($rollup['taxes'], 'value'));
    }

    public function testTwelveYearOldsAreFree(): void
    {
        $this->assertSame(13, $this->service->freeUnderAge());
    }
}
