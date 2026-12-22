<?php

declare(strict_types=1);

namespace HiEvents\Services\Domain\DayLicence;

use HiEvents\DomainObjects\AttendeeDayLicenceDomainObject;
use HiEvents\DomainObjects\AttendeeDomainObject;
use HiEvents\DomainObjects\Enums\DayLicenceCategory;
use HiEvents\DomainObjects\Generated\AttendeeDayLicenceDomainObjectAbstract;
use HiEvents\DomainObjects\Generated\AttendeeDomainObjectAbstract;
use HiEvents\DomainObjects\OrderDomainObject;
use HiEvents\DomainObjects\Status\AttendeeStatus;
use HiEvents\Helper\Currency;
use HiEvents\Repository\Eloquent\Value\Relationship;
use HiEvents\Repository\Interfaces\AttendeeDayLicenceRepositoryInterface;
use HiEvents\Repository\Interfaces\AttendeeRepositoryInterface;
use HiEvents\Services\Domain\DayLicence\DTO\DayLicenceSummaryDTO;
use Illuminate\Support\Collection;

/**
 * The day licences of an event's completed orders. A cancelled participant stays listed, as their
 * licence may have been collected, but counts in no category and owes nothing.
 */
class DayLicenceReportService
{
    public function __construct(
        private readonly AttendeeDayLicenceRepositoryInterface $licenceRepository,
        private readonly AttendeeRepositoryInterface           $attendeeRepository,
        private readonly DayLicencePricingService              $pricingService,
    )
    {
    }

    /**
     * @return Collection<int, AttendeeDayLicenceDomainObject> With their attendee and order.
     */
    public function licences(int $eventId): Collection
    {
        return $this->licenceRepository
            ->loadRelation(new Relationship(AttendeeDomainObject::class, name: 'attendee'))
            ->loadRelation(new Relationship(OrderDomainObject::class, name: 'order'))
            ->findWhere([AttendeeDayLicenceDomainObjectAbstract::EVENT_ID => $eventId])
            ->filter(fn(AttendeeDayLicenceDomainObject $licence) => $licence->getAttendee() !== null
                && $licence->getOrder()?->isOrderCompleted())
            ->sortBy(fn(AttendeeDayLicenceDomainObject $licence) => $licence->getId())
            ->values();
    }

    public function summary(int $eventId): DayLicenceSummaryDTO
    {
        $licences = $this->licences($eventId);
        $active = $licences->filter(fn(AttendeeDayLicenceDomainObject $licence) => $this->isActive($licence));
        $counts = $active->countBy(fn(AttendeeDayLicenceDomainObject $licence) => $licence->getCategory());

        $activeAttendees = $this->attendeeRepository->countWhere([
            AttendeeDomainObjectAbstract::EVENT_ID => $eventId,
            AttendeeDomainObjectAbstract::STATUS => AttendeeStatus::ACTIVE->name,
        ]);

        return new DayLicenceSummaryDTO(
            paid_count: $counts->get(DayLicenceCategory::STANDARD->name, 0),
            under_free_age_count: $counts->get(DayLicenceCategory::UNDER_FREE_AGE->name, 0),
            free_registration_count: $counts->get(DayLicenceCategory::FREE_REGISTRATION->name, 0),
            member_count: $counts->get(DayLicenceCategory::MEMBER->name, 0),
            without_licence_count: max(0, $activeAttendees - $active->count()),
            total_collected: Currency::round($licences->sum(
                fn(AttendeeDayLicenceDomainObject $licence) => $licence->getCollected()
            )),
            total_owed: Currency::round($licences->sum(
                fn(AttendeeDayLicenceDomainObject $licence) => $this->owed($licence)
            )),
            currency: $this->pricingService->currency(),
        );
    }

    public function owed(AttendeeDayLicenceDomainObject $licence): float
    {
        return $this->isActive($licence) ? max(0.0, $licence->getBalance()) : 0.0;
    }

    private function isActive(AttendeeDayLicenceDomainObject $licence): bool
    {
        return $licence->getAttendee()?->getStatus() === AttendeeStatus::ACTIVE->name;
    }
}
