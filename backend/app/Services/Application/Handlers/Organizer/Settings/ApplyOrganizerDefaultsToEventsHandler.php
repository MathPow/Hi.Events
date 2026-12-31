<?php

namespace HiEvents\Services\Application\Handlers\Organizer\Settings;

use HiEvents\DomainObjects\Enums\OrganizerDefaultsGroup;
use HiEvents\DomainObjects\OrganizerSettingDomainObject;
use HiEvents\Repository\Interfaces\EventRepositoryInterface;
use HiEvents\Repository\Interfaces\EventSettingsRepositoryInterface;
use HiEvents\Repository\Interfaces\OrganizerSettingsRepositoryInterface;
use HiEvents\Services\Application\Handlers\Organizer\DTO\ApplyOrganizerDefaultsToEventsDTO;
use Illuminate\Database\DatabaseManager;
use Throwable;

/**
 * « Appliquer à mes événements à venir »: the organizer's default values, on the events it already has.
 */
class ApplyOrganizerDefaultsToEventsHandler
{
    public function __construct(
        private readonly OrganizerSettingsRepositoryInterface $organizerSettingsRepository,
        private readonly EventSettingsRepositoryInterface     $eventSettingsRepository,
        private readonly EventRepositoryInterface             $eventRepository,
        private readonly DatabaseManager                      $databaseManager,
    )
    {
    }

    /**
     * @return int How many events now have these values.
     * @throws Throwable
     */
    public function handle(ApplyOrganizerDefaultsToEventsDTO $data): int
    {
        $eventIds = $this->eventRepository->findUpcomingEventIdsForOrganizer($data->organizerId);

        if ($eventIds === []) {
            return 0;
        }

        /** @var OrganizerSettingDomainObject $settings */
        $settings = $this->organizerSettingsRepository->findFirstWhere(['organizer_id' => $data->organizerId]);

        return $this->databaseManager->transaction(fn() => match ($data->group) {
            OrganizerDefaultsGroup::EVENT_DEFAULTS => $this->applyEventDefaults($settings, $eventIds),
            OrganizerDefaultsGroup::FEES => $this->applyFees($settings, $eventIds),
        });
    }

    /**
     * @param int[] $eventIds
     */
    private function applyEventDefaults(OrganizerSettingDomainObject $settings, array $eventIds): int
    {
        // An event with the day licence needs the details of each participant.
        $this->eventSettingsRepository->updateWhere(
            ['attendee_details_collection_method' => $settings->getDefaultAttendeeDetailsCollectionMethod()],
            [['event_id', 'in', $eventIds], 'day_licence_enabled' => false],
        );

        return $this->eventSettingsRepository->updateWhere(
            [
                'show_marketing_opt_in' => $settings->getDefaultShowMarketingOptIn(),
                'allow_attendee_self_edit' => $settings->getDefaultAllowAttendeeSelfEdit(),
            ],
            [['event_id', 'in', $eventIds]],
        );
    }

    /**
     * @param int[] $eventIds
     */
    private function applyFees(OrganizerSettingDomainObject $settings, array $eventIds): int
    {
        return $this->eventSettingsRepository->updateWhere(
            [
                'pass_platform_fee_to_buyer' => $settings->getDefaultPassPlatformFeeToBuyer(),
                'pass_processing_fee_to_buyer' => $settings->getDefaultPassProcessingFeeToBuyer(),
            ],
            [['event_id', 'in', $eventIds]],
        );
    }
}
