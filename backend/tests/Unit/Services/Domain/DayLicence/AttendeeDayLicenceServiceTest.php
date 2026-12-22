<?php

namespace Tests\Unit\Services\Domain\DayLicence;

use HiEvents\DomainObjects\AttendeeDayLicenceDomainObject;
use HiEvents\DomainObjects\AttendeeDomainObject;
use HiEvents\DomainObjects\EventDomainObject;
use HiEvents\DomainObjects\EventSettingDomainObject;
use HiEvents\Repository\Interfaces\AttendeeDayLicenceRepositoryInterface;
use HiEvents\Repository\Interfaces\EventRepositoryInterface;
use HiEvents\Repository\Interfaces\EventSettingsRepositoryInterface;
use HiEvents\Services\Domain\DayLicence\AttendeeDayLicenceService;
use HiEvents\Services\Domain\DayLicence\DayLicenceAssessmentService;
use HiEvents\Services\Domain\DayLicence\DayLicencePricingService;
use HiEvents\Services\Domain\DayLicence\DayLicenceQuestionService;
use HiEvents\Services\Domain\DayLicence\DTO\ManualDayLicenceParticipantDTO;
use HiEvents\Services\Domain\Waiver\WaiverService;
use HiEvents\Services\Infrastructure\Membership\MembershipVerifierInterface;
use Illuminate\Validation\ValidationException;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;

class AttendeeDayLicenceServiceTest extends TestCase
{
    private AttendeeDayLicenceRepositoryInterface|MockInterface $licences;
    private EventSettingsRepositoryInterface|MockInterface $settings;
    private DayLicenceQuestionService|MockInterface $questions;
    private WaiverService|MockInterface $waiver;
    private AttendeeDayLicenceService $service;
    private ?array $created = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->licences = Mockery::mock(AttendeeDayLicenceRepositoryInterface::class);
        $this->licences->shouldReceive('create')->andReturnUsing(function (array $data) {
            $this->created = $data;

            return new AttendeeDayLicenceDomainObject();
        });

        $this->settings = Mockery::mock(EventSettingsRepositoryInterface::class);
        $this->settings->shouldReceive('findFirstWhere')
            ->andReturn((new EventSettingDomainObject())->setDayLicenceEnabled(true))->byDefault();

        $events = Mockery::mock(EventRepositoryInterface::class);
        $events->shouldReceive('findById')->andReturn((new EventDomainObject())->setId(10));

        $this->waiver = Mockery::mock(WaiverService::class);
        $this->waiver->shouldReceive('isUnderAgeOnEventDay')->andReturnUsing(
            fn(?string $dateOfBirth, EventDomainObject $event, int $age) => $age === 13 && $dateOfBirth === '2016-01-01'
        );
        $this->questions = Mockery::mock(DayLicenceQuestionService::class);
        $this->questions->shouldReceive('saveAnswers')->byDefault();

        // No membership check outside the checkout.
        $verifier = Mockery::mock(MembershipVerifierInterface::class);
        $verifier->shouldNotReceive('verify');

        $pricing = new DayLicencePricingService(config());

        $this->service = new AttendeeDayLicenceService(
            $this->licences,
            $events,
            $this->settings,
            new DayLicenceAssessmentService($pricing, $verifier),
            $pricing,
            $this->questions,
            $this->waiver,
        );
    }

    public function testAManualAttendeeOwesALicenceNobodyCollectedOnline(): void
    {
        $this->questions->shouldReceive('saveAnswers')->once()->withArgs(fn($attendee, array $answers) => $answers === [
            'date_of_birth' => '1990-01-01',
            'city' => 'Québec',
            'postal_code' => 'G1R 1A1',
        ]);

        $this->service->recordForManualAttendee($this->attendee(), $this->participant(), 3, 40.0);

        $this->assertSame('STANDARD', $this->created['category']);
        $this->assertSame(5.0, $this->created['amount']);
        $this->assertSame(0.75, $this->created['tax']);
        $this->assertSame(0, $this->created['collected']);
        $this->assertSame(3, $this->created['product_price_id']);
    }

    public function testAChildAndAFreeRegistrationOweNothing(): void
    {
        $this->service->recordForManualAttendee($this->attendee(), $this->participant('2016-01-01'), 3, 40.0);
        $this->assertSame('UNDER_FREE_AGE', $this->created['category']);
        $this->assertSame(0.0, $this->created['amount']);

        $this->service->recordForManualAttendee($this->attendee(), $this->participant(), 3, 0.0);
        $this->assertSame('FREE_REGISTRATION', $this->created['category']);
    }

    public function testNothingIsAskedOrRecordedWhenTheEventHasNoLicence(): void
    {
        $this->settings->shouldReceive('findFirstWhere')->andReturn(new EventSettingDomainObject());

        $this->service->validateManualParticipant(10, new ManualDayLicenceParticipantDTO(null, null, null, null, null));
        $this->service->recordForManualAttendee($this->attendee(), $this->participant(), 3, 40.0);

        $this->assertNull($this->created);
    }

    public function testAManualParticipantMustBeIdentified(): void
    {
        try {
            $this->service->validateManualParticipant(10, new ManualDayLicenceParticipantDTO('Tremblay', 'a@example.com', '1990-01-01', ' ', null));
            $this->fail('Missing information was accepted.');
        } catch (ValidationException $exception) {
            $this->assertSame(['city', 'postal_code'], array_keys($exception->errors()));
        }
    }

    private function participant(string $dateOfBirth = '1990-01-01'): ManualDayLicenceParticipantDTO
    {
        return new ManualDayLicenceParticipantDTO('Tremblay', 'marie@example.com', $dateOfBirth, 'Québec', 'G1R 1A1');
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
}
