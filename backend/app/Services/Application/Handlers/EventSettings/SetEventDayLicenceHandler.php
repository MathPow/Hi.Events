<?php

declare(strict_types=1);

namespace HiEvents\Services\Application\Handlers\EventSettings;

use HiEvents\DomainObjects\Enums\AttendeeDetailsCollectionMethod;
use HiEvents\DomainObjects\EventSettingDomainObject;
use HiEvents\DomainObjects\Generated\EventSettingDomainObjectAbstract;
use HiEvents\Exceptions\DayLicenceNotAvailableException;
use HiEvents\Repository\Interfaces\AccountRepositoryInterface;
use HiEvents\Repository\Interfaces\EventRepositoryInterface;
use HiEvents\Repository\Interfaces\EventSettingsRepositoryInterface;
use HiEvents\Services\Application\Handlers\EventSettings\DTO\SetEventDayLicenceDTO;
use HiEvents\Services\Domain\DayLicence\DayLicencePricingService;
use HiEvents\Services\Domain\DayLicence\DayLicenceProductService;
use HiEvents\Services\Domain\DayLicence\DayLicenceQuestionService;
use Illuminate\Database\DatabaseManager;
use Throwable;

/**
 * Turns the day licence of Athletisme Quebec on or off for a sanctioned event. Only an account
 * a superadmin has allowed can turn it on. On, each participant is identified on their own
 * ticket and asked their date of birth: both decide who pays the licence.
 */
class SetEventDayLicenceHandler
{
    public function __construct(
        private readonly AccountRepositoryInterface       $accountRepository,
        private readonly EventRepositoryInterface         $eventRepository,
        private readonly EventSettingsRepositoryInterface $eventSettingsRepository,
        private readonly DayLicenceQuestionService        $questionService,
        private readonly DayLicenceProductService         $productService,
        private readonly DayLicencePricingService         $pricingService,
        private readonly DatabaseManager                  $databaseManager,
    )
    {
    }

    /**
     * @throws DayLicenceNotAvailableException|Throwable
     */
    public function handle(SetEventDayLicenceDTO $dto): EventSettingDomainObject
    {
        if (!$dto->enabled) {
            return $this->save($dto->eventId, [EventSettingDomainObjectAbstract::DAY_LICENCE_ENABLED => false]);
        }

        if (!$this->accountRepository->findById($dto->accountId)->getDayLicenceAllowed()) {
            throw new DayLicenceNotAvailableException(
                __('The day licence is not turned on for your organization yet. Contact us to activate it.')
            );
        }

        if ($this->eventRepository->findById($dto->eventId)->getCurrency() !== $this->pricingService->currency()) {
            throw new DayLicenceNotAvailableException(
                __('The day licence is only available for events sold in Canadian dollars.')
            );
        }

        return $this->databaseManager->transaction(function () use ($dto) {
            $this->productService->ensureForEvent($dto->eventId);
            $this->questionService->ensureDateOfBirthQuestion($dto->eventId);

            return $this->save($dto->eventId, [
                EventSettingDomainObjectAbstract::DAY_LICENCE_ENABLED => true,
                EventSettingDomainObjectAbstract::ATTENDEE_DETAILS_COLLECTION_METHOD => AttendeeDetailsCollectionMethod::PER_TICKET->name,
            ]);
        });
    }

    private function save(int $eventId, array $attributes): EventSettingDomainObject
    {
        $this->eventSettingsRepository->updateWhere($attributes, [
            EventSettingDomainObjectAbstract::EVENT_ID => $eventId,
        ]);

        return $this->eventSettingsRepository->findFirstWhere([
            EventSettingDomainObjectAbstract::EVENT_ID => $eventId,
        ]);
    }
}
