<?php

declare(strict_types=1);

namespace HiEvents\Services\Application\Handlers\EventSettings;

use HiEvents\DomainObjects\Enums\AttendeeDetailsCollectionMethod;
use HiEvents\DomainObjects\Enums\ProductType;
use HiEvents\DomainObjects\Enums\QuestionBelongsTo;
use HiEvents\DomainObjects\Enums\QuestionPresetKey;
use HiEvents\DomainObjects\Enums\QuestionTypeEnum;
use HiEvents\DomainObjects\EventSettingDomainObject;
use HiEvents\DomainObjects\Generated\EventSettingDomainObjectAbstract;
use HiEvents\DomainObjects\Generated\ProductDomainObjectAbstract;
use HiEvents\DomainObjects\Generated\QuestionDomainObjectAbstract;
use HiEvents\DomainObjects\ProductDomainObject;
use HiEvents\DomainObjects\QuestionDomainObject;
use HiEvents\Exceptions\DayLicenceNotAvailableException;
use HiEvents\Repository\Interfaces\AccountRepositoryInterface;
use HiEvents\Repository\Interfaces\EventRepositoryInterface;
use HiEvents\Repository\Interfaces\EventSettingsRepositoryInterface;
use HiEvents\Repository\Interfaces\ProductRepositoryInterface;
use HiEvents\Repository\Interfaces\QuestionRepositoryInterface;
use HiEvents\Services\Application\Handlers\EventSettings\DTO\SetEventDayLicenceDTO;
use HiEvents\Services\Domain\DayLicence\DayLicencePricingService;
use HiEvents\Services\Domain\DayLicence\DayLicenceProductService;
use HiEvents\Services\Domain\Question\CreateQuestionService;
use HiEvents\Services\Domain\Question\SensitiveAnswerPurgeService;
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
        private readonly ProductRepositoryInterface       $productRepository,
        private readonly QuestionRepositoryInterface      $questionRepository,
        private readonly CreateQuestionService            $createQuestionService,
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
            $this->ensureDateOfBirthQuestion($dto->eventId);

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

    /**
     * @throws Throwable
     */
    private function ensureDateOfBirthQuestion(int $eventId): void
    {
        $exists = $this->questionRepository->findFirstWhere([
            QuestionDomainObjectAbstract::EVENT_ID => $eventId,
            QuestionDomainObjectAbstract::PRESET_KEY => QuestionPresetKey::DATE_OF_BIRTH->value,
        ]);

        $ticketIds = $this->productRepository
            ->findWhere([
                ProductDomainObjectAbstract::EVENT_ID => $eventId,
                ProductDomainObjectAbstract::PRODUCT_TYPE => ProductType::TICKET->name,
            ])
            ->map(fn(ProductDomainObject $product) => $product->getId())
            ->all();

        if ($exists !== null || $ticketIds === []) {
            return;
        }

        $this->createQuestionService->createQuestion(
            (new QuestionDomainObject())
                ->setEventId($eventId)
                ->setPresetKey(QuestionPresetKey::DATE_OF_BIRTH->value)
                ->setTitle(__('Date of birth'))
                ->setType(QuestionTypeEnum::DATE->name)
                ->setRequired(true)
                ->setBelongsTo(QuestionBelongsTo::PRODUCT->name)
                ->setIsHidden(false)
                ->setIsSensitive(true)
                ->setDescription(__('Only the organizers see this answer. It is erased :days days after the event.', [
                    'days' => SensitiveAnswerPurgeService::RETENTION_DAYS,
                ])),
            $ticketIds,
        );
    }
}
