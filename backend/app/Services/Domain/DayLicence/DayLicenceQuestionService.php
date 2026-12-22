<?php

declare(strict_types=1);

namespace HiEvents\Services\Domain\DayLicence;

use HiEvents\DomainObjects\Enums\ProductType;
use HiEvents\DomainObjects\Enums\QuestionBelongsTo;
use HiEvents\DomainObjects\Enums\QuestionPresetKey;
use HiEvents\DomainObjects\Enums\QuestionTypeEnum;
use HiEvents\DomainObjects\Generated\ProductDomainObjectAbstract;
use HiEvents\DomainObjects\Generated\QuestionDomainObjectAbstract;
use HiEvents\DomainObjects\ProductDomainObject;
use HiEvents\DomainObjects\QuestionDomainObject;
use HiEvents\Repository\Interfaces\ProductRepositoryInterface;
use HiEvents\Repository\Interfaces\QuestionRepositoryInterface;
use HiEvents\Services\Domain\Question\CreateQuestionService;
use HiEvents\Services\Domain\Question\SensitiveAnswerPurgeService;
use Throwable;

/**
 * The age decides who pays the licence: every ticket of the event asks the date of birth, and
 * requires it.
 */
class DayLicenceQuestionService
{
    public function __construct(
        private readonly QuestionRepositoryInterface $questionRepository,
        private readonly ProductRepositoryInterface  $productRepository,
        private readonly CreateQuestionService       $createQuestionService,
    )
    {
    }

    /**
     * @throws Throwable
     */
    public function ensureDateOfBirthQuestion(int $eventId): void
    {
        $ticketIds = $this->productRepository
            ->findWhere([
                ProductDomainObjectAbstract::EVENT_ID => $eventId,
                ProductDomainObjectAbstract::PRODUCT_TYPE => ProductType::TICKET->name,
            ])
            ->map(fn(ProductDomainObject $product) => $product->getId())
            ->all();

        if ($ticketIds === []) {
            return;
        }

        $question = $this->questionRepository
            ->loadRelation(ProductDomainObject::class)
            ->findFirstWhere([
                QuestionDomainObjectAbstract::EVENT_ID => $eventId,
                QuestionDomainObjectAbstract::PRESET_KEY => QuestionPresetKey::DATE_OF_BIRTH->value,
            ]);

        if ($question === null) {
            $this->createQuestion($eventId, $ticketIds);
            return;
        }

        $askedFor = ($question->getProducts() ?? collect())
            ->map(fn(ProductDomainObject $product) => $product->getId())
            ->all();

        if (array_diff($ticketIds, $askedFor) === [] && $question->getRequired() && !$question->getIsHidden()) {
            return;
        }

        $this->questionRepository->updateQuestion(
            questionId: $question->getId(),
            eventId: $eventId,
            attributes: [
                QuestionDomainObjectAbstract::REQUIRED => true,
                QuestionDomainObjectAbstract::IS_HIDDEN => false,
            ],
            productIds: array_values(array_unique([...$askedFor, ...$ticketIds])),
        );
    }

    /**
     * @throws Throwable
     */
    private function createQuestion(int $eventId, array $ticketIds): void
    {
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
