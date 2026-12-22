<?php

namespace Tests\Unit\Services\Domain\DayLicence;

use HiEvents\DomainObjects\AttendeeDayLicenceDomainObject;
use HiEvents\DomainObjects\AttendeeDomainObject;
use HiEvents\DomainObjects\OrderDomainObject;
use HiEvents\DomainObjects\Status\AttendeeStatus;
use HiEvents\DomainObjects\Status\OrderStatus;
use HiEvents\Repository\Interfaces\AttendeeDayLicenceRepositoryInterface;
use HiEvents\Repository\Interfaces\AttendeeRepositoryInterface;
use HiEvents\Services\Domain\DayLicence\DayLicencePricingService;
use HiEvents\Services\Domain\DayLicence\DayLicenceReportService;
use Mockery;
use Tests\TestCase;

class DayLicenceReportServiceTest extends TestCase
{
    public function testTheSummaryCountsActiveParticipantsAndWhatIsOwed(): void
    {
        $licences = Mockery::mock(AttendeeDayLicenceRepositoryInterface::class);
        $licences->shouldReceive('loadRelation')->andReturnSelf();
        $licences->shouldReceive('findWhere')->andReturn(collect([
            $this->licence(1, 'STANDARD', 5.0, 0.75, 5.75),
            // Sold at the door: nothing collected online.
            $this->licence(2, 'STANDARD', 5.0, 0.75, 0.0),
            // Paid by an adult, now held by a child.
            $this->licence(3, 'UNDER_FREE_AGE', 0.0, 0.0, 5.75),
            $this->licence(4, 'MEMBER', 0.0, 0.0, 0.0),
            $this->licence(5, 'STANDARD', 5.0, 0.75, 5.75, cancelled: true),
            $this->licence(6, 'STANDARD', 5.0, 0.75, 0.0, cancelled: true),
            $this->licence(7, 'STANDARD', 5.0, 0.75, 5.75, orderStatus: OrderStatus::RESERVED->name),
        ]));

        $attendees = Mockery::mock(AttendeeRepositoryInterface::class);
        $attendees->shouldReceive('countWhere')->andReturn(6);

        $summary = (new DayLicenceReportService($licences, $attendees, new DayLicencePricingService(config())))->summary(10);

        $this->assertSame(2, $summary->paid_count);
        $this->assertSame(1, $summary->under_free_age_count);
        $this->assertSame(0, $summary->free_registration_count);
        $this->assertSame(1, $summary->member_count);
        $this->assertSame(2, $summary->without_licence_count);
        $this->assertSame(17.25, $summary->total_collected);
        $this->assertSame(5.75, $summary->total_owed);
    }

    private function licence(
        int    $id,
        string $category,
        float  $amount,
        float  $tax,
        float  $collected,
        bool   $cancelled = false,
        string $orderStatus = 'COMPLETED',
    ): AttendeeDayLicenceDomainObject
    {
        return (new AttendeeDayLicenceDomainObject())
            ->setAttendee((new AttendeeDomainObject())->setStatus(
                $cancelled ? AttendeeStatus::CANCELLED->name : AttendeeStatus::ACTIVE->name
            ))
            ->setOrder((new OrderDomainObject())->setStatus($orderStatus))
            ->setId($id)
            ->setCategory($category)
            ->setAmount($amount)
            ->setTax($tax)
            ->setCollected($collected);
    }
}
