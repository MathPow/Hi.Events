<?php

namespace Tests\Unit\Services\Domain\DayLicence;

use HiEvents\DomainObjects\AttendeeDayLicenceDomainObject;
use HiEvents\DomainObjects\AttendeeDomainObject;
use HiEvents\DomainObjects\EventDomainObject;
use HiEvents\DomainObjects\EventSettingDomainObject;
use HiEvents\DomainObjects\OrderItemDomainObject;
use HiEvents\Repository\Interfaces\AttendeeDayLicenceRepositoryInterface;
use HiEvents\Repository\Interfaces\EventRepositoryInterface;
use HiEvents\Repository\Interfaces\EventSettingsRepositoryInterface;
use HiEvents\Repository\Interfaces\OrderItemRepositoryInterface;
use HiEvents\Services\Domain\DayLicence\AttendeeDayLicenceService;
use HiEvents\Services\Domain\DayLicence\DayLicenceAssessmentService;
use HiEvents\Services\Domain\DayLicence\DayLicencePricingService;
use HiEvents\Services\Domain\Waiver\WaiverService;
use HiEvents\Services\Infrastructure\Membership\UnavailableMembershipVerifier;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;

class AttendeeDayLicenceServiceTest extends TestCase
{
    private AttendeeDayLicenceRepositoryInterface|MockInterface $licences;
    private EventSettingsRepositoryInterface|MockInterface $settings;
    private OrderItemRepositoryInterface|MockInterface $orderItems;
    private WaiverService|MockInterface $waiver;
    private AttendeeDayLicenceService $service;
    private ?array $created = null;
    private ?array $updated = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->licences = Mockery::mock(AttendeeDayLicenceRepositoryInterface::class);
        $this->licences->shouldReceive('create')->andReturnUsing(function (array $data) {
            $this->created = $data;

            return new AttendeeDayLicenceDomainObject();
        });
        $this->licences->shouldReceive('updateFromArray')->andReturnUsing(function (int $id, array $data) {
            $this->updated = $data;

            return new AttendeeDayLicenceDomainObject();
        });

        $this->settings = Mockery::mock(EventSettingsRepositoryInterface::class);
        $this->settings->shouldReceive('findFirstWhere')
            ->andReturn((new EventSettingDomainObject())->setDayLicenceEnabled(true))->byDefault();

        $this->orderItems = Mockery::mock(OrderItemRepositoryInterface::class);
        $this->orderItems->shouldReceive('findFirstWhere')
            ->andReturn((new OrderItemDomainObject())->setPrice(40.0))->byDefault();

        $events = Mockery::mock(EventRepositoryInterface::class);
        $events->shouldReceive('findById')->andReturn((new EventDomainObject())->setId(10));

        $this->waiver = Mockery::mock(WaiverService::class);
        $pricing = new DayLicencePricingService(config());

        $this->service = new AttendeeDayLicenceService(
            $this->licences,
            $events,
            $this->settings,
            $this->orderItems,
            new DayLicenceAssessmentService($pricing, new UnavailableMembershipVerifier()),
            $pricing,
            $this->waiver,
        );
    }

    public function testAManualAttendeeOwesALicenceNobodyCollectedOnline(): void
    {
        $this->service->recordForManualAttendee($this->attendee(), 3, 40.0, false);

        $this->assertSame('STANDARD', $this->created['category']);
        $this->assertSame(5.0, $this->created['amount']);
        $this->assertSame(0.75, $this->created['tax']);
        $this->assertSame(0, $this->created['collected']);
        $this->assertSame(3, $this->created['product_price_id']);
    }

    public function testAChildAndAFreeRegistrationOweNothing(): void
    {
        $this->service->recordForManualAttendee($this->attendee(), 3, 40.0, true);
        $this->assertSame('UNDER_FREE_AGE', $this->created['category']);
        $this->assertSame(0.0, $this->created['amount']);

        $this->service->recordForManualAttendee($this->attendee(), 3, 0.0, false);
        $this->assertSame('FREE_REGISTRATION', $this->created['category']);
    }

    public function testNothingIsRecordedWhenTheEventHasNoLicence(): void
    {
        $this->settings->shouldReceive('findFirstWhere')->andReturn(new EventSettingDomainObject());

        $this->service->recordForManualAttendee($this->attendee(), 3, 40.0, false);

        $this->assertNull($this->created);
    }

    public function testATransferToAnAdultKeepsWhatWasCollectedAndClearsTheAcknowledgement(): void
    {
        $this->licences->shouldReceive('findFirstWhere')->andReturn($this->licence());

        $this->service->reassessForNewHolder($this->attendee());

        $this->assertSame('STANDARD', $this->updated['category']);
        $this->assertSame(5.0, $this->updated['amount']);
        $this->assertNull($this->updated['acknowledged_at']);
        $this->assertArrayNotHasKey('collected', $this->updated);
    }

    public function testTheNewHolderDateOfBirthMakesTheLicenceFree(): void
    {
        $this->licences->shouldReceive('findFirstWhere')->andReturn($this->licence());
        $this->waiver->shouldReceive('isUnderAgeOnEventDay')
            ->withArgs(fn($dateOfBirth, $event, $age) => $dateOfBirth === '2016-01-01' && $age === 13)
            ->andReturnTrue();

        $this->service->reassessForNewHolder($this->attendee(), '2016-01-01', now());

        $this->assertSame('UNDER_FREE_AGE', $this->updated['category']);
        $this->assertSame(0.0, $this->updated['amount']);
        $this->assertNotNull($this->updated['acknowledged_at']);
    }

    public function testAFreeRegistrationStaysFreeOnceTransferred(): void
    {
        $this->licences->shouldReceive('findFirstWhere')->andReturn($this->licence());
        $this->orderItems->shouldReceive('findFirstWhere')->andReturn((new OrderItemDomainObject())->setPrice(0.0));

        $this->service->reassessForNewHolder($this->attendee());

        $this->assertSame('FREE_REGISTRATION', $this->updated['category']);
    }

    public function testATicketWithoutALicenceIsLeftAlone(): void
    {
        $this->licences->shouldReceive('findFirstWhere')->andReturnNull();

        $this->service->reassessForNewHolder($this->attendee());

        $this->assertNull($this->updated);
    }

    private function attendee(): AttendeeDomainObject
    {
        return (new AttendeeDomainObject())
            ->setId(5)
            ->setEventId(10)
            ->setOrderId(20)
            ->setFirstName('Marie')
            ->setLastName('Tremblay')
            ->setEmail('marie@example.com');
    }

    private function licence(): AttendeeDayLicenceDomainObject
    {
        return (new AttendeeDayLicenceDomainObject())
            ->setId(1)
            ->setOrderId(20)
            ->setProductPriceId(3)
            ->setCategory('UNDER_FREE_AGE')
            ->setMembershipStatus('UNVERIFIED');
    }
}
