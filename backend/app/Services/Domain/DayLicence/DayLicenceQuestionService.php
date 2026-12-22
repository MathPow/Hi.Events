<?php

declare(strict_types=1);

namespace HiEvents\Services\Domain\DayLicence;

use HiEvents\DomainObjects\AttendeeDomainObject;
use HiEvents\DomainObjects\Enums\ProductType;
use HiEvents\DomainObjects\Enums\QuestionBelongsTo;
use HiEvents\DomainObjects\Enums\QuestionPresetKey;
use HiEvents\DomainObjects\Enums\QuestionTypeEnum;
use HiEvents\DomainObjects\Generated\ProductDomainObjectAbstract;
use HiEvents\DomainObjects\Generated\QuestionAnswerDomainObjectAbstract;
use HiEvents\DomainObjects\Generated\QuestionDomainObjectAbstract;
use HiEvents\DomainObjects\ProductDomainObject;
use HiEvents\DomainObjects\QuestionAnswerDomainObject;
use HiEvents\DomainObjects\QuestionDomainObject;
use HiEvents\Repository\Interfaces\ProductRepositoryInterface;
use HiEvents\Repository\Interfaces\QuestionAnswerRepositoryInterface;
use HiEvents\Repository\Interfaces\QuestionRepositoryInterface;
use HiEvents\Services\Domain\Question\CreateQuestionService;
use HiEvents\Services\Domain\Question\SensitiveAnswerPurgeService;
use Illuminate\Support\Collection;
use Throwable;

/**
 * What the federation receives about each participant is asked on every ticket of the event: their
 * date of birth, which also decides who pays the licence, their gender, city, province and postal
 * code. Like the rest of the participant form, the answers are erased after the event.
 */
class DayLicenceQuestionService
{
    public const PRESET_KEYS = [
        QuestionPresetKey::DATE_OF_BIRTH,
        QuestionPresetKey::GENDER,
        QuestionPresetKey::CITY,
        QuestionPresetKey::PROVINCE,
        QuestionPresetKey::POSTAL_CODE,
    ];

    public function __construct(
        private readonly QuestionRepositoryInterface       $questionRepository,
        private readonly QuestionAnswerRepositoryInterface $questionAnswerRepository,
        private readonly ProductRepositoryInterface        $productRepository,
        private readonly CreateQuestionService             $createQuestionService,
    )
    {
    }

    /**
     * @throws Throwable
     */
    public function ensureQuestions(int $eventId): void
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

        $existing = $this->questionRepository
            ->loadRelation(ProductDomainObject::class)
            ->findWhere([QuestionDomainObjectAbstract::EVENT_ID => $eventId])
            ->keyBy(fn(QuestionDomainObject $question) => $question->getPresetKey() ?? '');

        foreach (self::PRESET_KEYS as $key) {
            $question = $existing->get($key->value);

            if ($question === null) {
                $this->createQuestionService->createQuestion($this->preset($key)->setEventId($eventId), $ticketIds);
                continue;
            }

            $this->askOnEveryTicket($question, $eventId, $ticketIds);
        }
    }

    /**
     * The answers given outside the checkout, by whoever registers the participant.
     *
     * @param array<string, string|null> $answers By preset key.
     */
    public function saveAnswers(AttendeeDomainObject $attendee, array $answers): void
    {
        foreach ($this->findQuestions($attendee->getEventId()) as $question) {
            $answer = $answers[$question->getPresetKey()] ?? null;

            if ($answer === null || $answer === '') {
                continue;
            }

            $this->questionAnswerRepository->create([
                QuestionAnswerDomainObjectAbstract::QUESTION_ID => $question->getId(),
                QuestionAnswerDomainObjectAbstract::ANSWER => $answer,
                QuestionAnswerDomainObjectAbstract::ORDER_ID => $attendee->getOrderId(),
                QuestionAnswerDomainObjectAbstract::PRODUCT_ID => $attendee->getProductId(),
                QuestionAnswerDomainObjectAbstract::ATTENDEE_ID => $attendee->getId(),
            ]);
        }
    }

    /**
     * @return array<int, array<string, string>> By attendee ID, then by preset key.
     */
    public function answers(int $eventId): array
    {
        $keys = $this->findQuestions($eventId)->mapWithKeys(
            fn(QuestionDomainObject $question) => [$question->getId() => $question->getPresetKey()]
        );

        if ($keys->isEmpty()) {
            return [];
        }

        $answers = [];

        $this->questionAnswerRepository
            ->findWhereIn(QuestionAnswerDomainObjectAbstract::QUESTION_ID, $keys->keys()->all())
            ->each(function (QuestionAnswerDomainObject $answer) use ($keys, &$answers) {
                $value = $answer->getAnswer();
                $value = is_array($value) ? implode(', ', array_filter($value, 'is_scalar')) : (string)$value;

                if ($answer->getAttendeeId() !== null && $value !== '') {
                    $answers[$answer->getAttendeeId()][$keys->get($answer->getQuestionId())] = $value;
                }
            });

        return $answers;
    }

    /**
     * @return Collection<int, QuestionDomainObject>
     */
    private function findQuestions(int $eventId): Collection
    {
        return $this->questionRepository->findWhereIn(
            QuestionDomainObjectAbstract::PRESET_KEY,
            array_map(static fn(QuestionPresetKey $key) => $key->value, self::PRESET_KEYS),
            [QuestionDomainObjectAbstract::EVENT_ID => $eventId],
        );
    }

    private function askOnEveryTicket(QuestionDomainObject $question, int $eventId, array $ticketIds): void
    {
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

    private function preset(QuestionPresetKey $key): QuestionDomainObject
    {
        $question = (new QuestionDomainObject())
            ->setPresetKey($key->value)
            ->setRequired(true)
            ->setBelongsTo(QuestionBelongsTo::PRODUCT->name)
            ->setIsHidden(false)
            ->setIsSensitive(true);

        return match ($key) {
            QuestionPresetKey::DATE_OF_BIRTH => $question->setTitle(__('Date of birth'))->setType(QuestionTypeEnum::DATE->name)
                // Said once, on the first of the questions.
                ->setDescription(__('These details are sent to Athlétisme Québec for the day licence, then erased :days days after the event.', [
                    'days' => SensitiveAnswerPurgeService::RETENTION_DAYS,
                ])),
            QuestionPresetKey::GENDER => $question->setTitle(__('Gender'))->setType(QuestionTypeEnum::DROPDOWN->name)
                ->setOptions([__('Woman'), __('Man'), __('Non-binary'), __('Prefer not to say')]),
            QuestionPresetKey::CITY => $question->setTitle(__('City'))->setType(QuestionTypeEnum::SINGLE_LINE_TEXT->name),
            QuestionPresetKey::PROVINCE => $question->setTitle(__('Province'))->setType(QuestionTypeEnum::SINGLE_LINE_TEXT->name),
            default => $question->setTitle(__('Postal code'))->setType(QuestionTypeEnum::SINGLE_LINE_TEXT->name),
        };
    }
}
