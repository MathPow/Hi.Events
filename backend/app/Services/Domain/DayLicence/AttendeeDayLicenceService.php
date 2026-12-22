<?php

declare(strict_types=1);

namespace HiEvents\Services\Domain\DayLicence;

use Carbon\CarbonInterface;
use HiEvents\DomainObjects\AttendeeDayLicenceDomainObject;
use HiEvents\DomainObjects\AttendeeDomainObject;
use HiEvents\DomainObjects\Generated\AttendeeDayLicenceDomainObjectAbstract;
use HiEvents\DomainObjects\Generated\EventSettingDomainObjectAbstract;
use HiEvents\DomainObjects\Generated\OrderItemDomainObjectAbstract;
use HiEvents\Repository\Interfaces\AttendeeDayLicenceRepositoryInterface;
use HiEvents\Repository\Interfaces\EventRepositoryInterface;
use HiEvents\Repository\Interfaces\EventSettingsRepositoryInterface;
use HiEvents\Repository\Interfaces\OrderItemRepositoryInterface;
use HiEvents\Services\Domain\Waiver\WaiverService;

/**
 * The day licence of a participant outside the online checkout: added by hand or at the door, or
 * holding a ticket someone else gave them. Nothing is collected online then, so what the licence
 * costs beyond what was already collected is owed by the organizer.
 */
class AttendeeDayLicenceService
{
    public function __construct(
        private readonly AttendeeDayLicenceRepositoryInterface $licenceRepository,
        private readonly EventRepositoryInterface              $eventRepository,
        private readonly EventSettingsRepositoryInterface      $eventSettingsRepository,
        private readonly OrderItemRepositoryInterface          $orderItemRepository,
        private readonly DayLicenceAssessmentService           $assessmentService,
        private readonly DayLicencePricingService              $pricingService,
        private readonly WaiverService                         $waiverService,
    )
    {
    }

    public function isEnabledForEvent(int $eventId): bool
    {
        return (bool)$this->eventSettingsRepository
            ->findFirstWhere([EventSettingDomainObjectAbstract::EVENT_ID => $eventId])
            ?->getDayLicenceEnabled();
    }

    public function recordForManualAttendee(
        AttendeeDomainObject $attendee,
        int                  $productPriceId,
        float                $amountPaid,
        bool                 $isUnderFreeAge,
    ): void
    {
        if (!$this->isEnabledForEvent($attendee->getEventId())) {
            return;
        }

        $assessment = $this->assessmentService->assess(
            attendee: $attendee,
            dateOfBirth: null,
            isUnderFreeAge: $isUnderFreeAge,
            isFreeRegistration: $amountPaid <= 0,
        );

        $this->licenceRepository->create([
            ...$assessment->toAttributes(),
            AttendeeDayLicenceDomainObjectAbstract::EVENT_ID => $attendee->getEventId(),
            AttendeeDayLicenceDomainObjectAbstract::ORDER_ID => $attendee->getOrderId(),
            AttendeeDayLicenceDomainObjectAbstract::ATTENDEE_ID => $attendee->getId(),
            AttendeeDayLicenceDomainObjectAbstract::PRODUCT_PRICE_ID => $productPriceId,
            AttendeeDayLicenceDomainObjectAbstract::COLLECTED => 0,
        ]);
    }

    /**
     * The new holder of a transferred ticket: the licence is personal, so theirs is assessed anew
     * and waits for their own acknowledgement. What was collected for the ticket stays.
     */
    public function reassessForNewHolder(
        AttendeeDomainObject $holder,
        ?string              $dateOfBirth = null,
        ?CarbonInterface     $acknowledgedAt = null,
    ): void
    {
        $licence = $this->findForAttendee($holder->getId());

        if ($licence === null) {
            return;
        }

        $isUnderFreeAge = $dateOfBirth !== null && $this->waiverService->isUnderAgeOnEventDay(
            $dateOfBirth,
            $this->eventRepository->findById($holder->getEventId()),
            $this->pricingService->freeUnderAge(),
        );

        $assessment = $this->assessmentService->assess(
            attendee: $holder,
            dateOfBirth: $dateOfBirth,
            isUnderFreeAge: $isUnderFreeAge,
            isFreeRegistration: $this->isFreeRegistration($licence),
        );

        $this->licenceRepository->updateFromArray($licence->getId(), [
            ...$assessment->toAttributes(),
            AttendeeDayLicenceDomainObjectAbstract::ACKNOWLEDGED_AT => $acknowledgedAt?->toDateTimeString(),
        ]);
    }

    public function needsAcknowledgement(AttendeeDomainObject $attendee): bool
    {
        $licence = $this->findForAttendee($attendee->getId());

        return $licence !== null
            && $licence->getAcknowledgedAt() === null
            && $this->isEnabledForEvent($attendee->getEventId());
    }

    private function findForAttendee(int $attendeeId): ?AttendeeDayLicenceDomainObject
    {
        return $this->licenceRepository->findFirstWhere([
            AttendeeDayLicenceDomainObjectAbstract::ATTENDEE_ID => $attendeeId,
        ]);
    }

    private function isFreeRegistration(AttendeeDayLicenceDomainObject $licence): bool
    {
        $ticket = $this->orderItemRepository->findFirstWhere([
            OrderItemDomainObjectAbstract::ORDER_ID => $licence->getOrderId(),
            OrderItemDomainObjectAbstract::PRODUCT_PRICE_ID => $licence->getProductPriceId(),
        ]);

        return $ticket !== null && (float)$ticket->getPrice() <= 0;
    }
}
