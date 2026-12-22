<?php

declare(strict_types=1);

namespace HiEvents\Services\Domain\DayLicence;

use HiEvents\DomainObjects\AttendeeDomainObject;
use HiEvents\DomainObjects\Enums\QuestionPresetKey;
use HiEvents\DomainObjects\Generated\AttendeeDayLicenceDomainObjectAbstract;
use HiEvents\DomainObjects\Generated\EventSettingDomainObjectAbstract;
use HiEvents\Repository\Interfaces\AttendeeDayLicenceRepositoryInterface;
use HiEvents\Repository\Interfaces\EventRepositoryInterface;
use HiEvents\Repository\Interfaces\EventSettingsRepositoryInterface;
use HiEvents\Services\Domain\DayLicence\DTO\ManualDayLicenceParticipantDTO;
use HiEvents\Services\Domain\Waiver\WaiverService;
use Illuminate\Validation\ValidationException;

/**
 * The day licence of a participant added by hand or sold at the door. The federation's rules: no
 * membership check, so members pay it too, and the organizer who took the money remits it to the
 * platform with the participant's details.
 */
class AttendeeDayLicenceService
{
    public function __construct(
        private readonly AttendeeDayLicenceRepositoryInterface $licenceRepository,
        private readonly EventRepositoryInterface              $eventRepository,
        private readonly EventSettingsRepositoryInterface      $eventSettingsRepository,
        private readonly DayLicenceAssessmentService           $assessmentService,
        private readonly DayLicencePricingService              $pricingService,
        private readonly DayLicenceQuestionService             $questionService,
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

    /**
     * The insurance covers people by name: each participant must be identified.
     *
     * @throws ValidationException
     */
    public function validateManualParticipant(int $eventId, ManualDayLicenceParticipantDTO $participant): void
    {
        if (!$this->isEnabledForEvent($eventId)) {
            return;
        }

        $required = [
            'last_name' => $participant->lastName,
            'email' => $participant->email,
            'date_of_birth' => $participant->dateOfBirth,
            'city' => $participant->city,
            'postal_code' => $participant->postalCode,
        ];

        $missing = array_filter($required, static fn(?string $value) => trim((string)$value) === '');

        if ($missing !== []) {
            throw ValidationException::withMessages(array_map(
                static fn() => __('The day licence requires this information.'),
                $missing,
            ));
        }
    }

    public function recordForManualAttendee(
        AttendeeDomainObject           $attendee,
        ManualDayLicenceParticipantDTO $participant,
        int                            $productPriceId,
        float                          $amountPaid,
    ): void
    {
        if (!$this->isEnabledForEvent($attendee->getEventId())) {
            return;
        }

        $assessment = $this->assessmentService->assess(
            lookup: null,
            isUnderFreeAge: $this->waiverService->isUnderAgeOnEventDay(
                $participant->dateOfBirth,
                $this->eventRepository->findById($attendee->getEventId()),
                $this->pricingService->freeUnderAge(),
            ),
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

        $this->questionService->saveAnswers($attendee, [
            QuestionPresetKey::DATE_OF_BIRTH->value => $participant->dateOfBirth,
            QuestionPresetKey::CITY->value => $participant->city,
            QuestionPresetKey::POSTAL_CODE->value => $participant->postalCode,
        ]);
    }
}
