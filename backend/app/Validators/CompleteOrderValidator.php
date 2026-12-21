<?php

declare(strict_types=1);

namespace HiEvents\Validators;

use HiEvents\DomainObjects\Enums\ProductType;
use HiEvents\DomainObjects\Enums\QuestionBelongsTo;
use HiEvents\DomainObjects\Enums\QuestionPresetKey;
use HiEvents\DomainObjects\EventSettingDomainObject;
use HiEvents\DomainObjects\Generated\ProductDomainObjectAbstract;
use HiEvents\DomainObjects\Generated\QuestionDomainObjectAbstract;
use HiEvents\DomainObjects\OrderItemDomainObject;
use HiEvents\DomainObjects\ProductDomainObject;
use HiEvents\DomainObjects\ProductPriceDomainObject;
use HiEvents\DomainObjects\QuestionDomainObject;
use HiEvents\Repository\Eloquent\Value\Relationship;
use HiEvents\Repository\Interfaces\EventRepositoryInterface;
use HiEvents\Repository\Interfaces\EventSettingsRepositoryInterface;
use HiEvents\Repository\Interfaces\OrderRepositoryInterface;
use HiEvents\Repository\Interfaces\ProductRepositoryInterface;
use HiEvents\Repository\Interfaces\QuestionRepositoryInterface;
use HiEvents\Validators\Rules\OrderQuestionRule;
use HiEvents\Services\Domain\Waiver\WaiverService;
use HiEvents\Validators\Rules\ProductQuestionRule;
use HiEvents\Validators\Rules\ProductWaiverRule;
use HiEvents\Validators\Rules\ProductDocumentsRule;
use HiEvents\Repository\Interfaces\OrganizerDocumentRepositoryInterface;
use HiEvents\Services\Domain\Document\DocumentSigningService;
use HiEvents\Services\Domain\Waiver\ParticipantSigningPolicy;
use Illuminate\Routing\Route;
use Illuminate\Support\Collection;

class CompleteOrderValidator extends BaseValidator
{
    public function __construct(
        private readonly QuestionRepositoryInterface      $questionRepository,
        private readonly ProductRepositoryInterface       $productRepository,
        private readonly EventSettingsRepositoryInterface $eventSettingsRepository,
        private readonly Route                            $route,
        private readonly EventRepositoryInterface         $eventRepository,
        private readonly WaiverService                    $waiverService,
        private readonly OrganizerDocumentRepositoryInterface $documentRepository,
        private readonly DocumentSigningService           $documentSigningService,
        private readonly ParticipantSigningPolicy         $signingPolicy,
        private readonly OrderRepositoryInterface         $orderRepository,
    )
    {
    }

    public function rules(): array
    {
        $questions = $this->questionRepository
            ->loadRelation(
                new Relationship(ProductDomainObject::class, [
                    new Relationship(ProductPriceDomainObject::class)
                ])
            )
            ->findWhere(
                [QuestionDomainObjectAbstract::EVENT_ID => $this->route->parameter('event_id')]
            );

        $orderQuestions = $questions->filter(
            fn(QuestionDomainObject $question) => $question->getBelongsTo() === QuestionBelongsTo::ORDER->name
        );

        $productQuestions = $questions->filter(
            fn(QuestionDomainObject $question) => $question->getBelongsTo() === QuestionBelongsTo::PRODUCT->name
        );

        $products = $this->productRepository
            ->loadRelation(ProductPriceDomainObject::class)
            ->findWhere(
                [ProductDomainObjectAbstract::EVENT_ID => $this->route->parameter('event_id')]
            );

        /** @var EventSettingDomainObject $eventSettings */
        $eventSettings = $this->eventSettingsRepository->findFirstWhere([
            'event_id' => $this->route->parameter('event_id'),
        ]);

        $addressRules = $eventSettings->getRequireBillingAddress() ? [
            'order.address' => 'array',
            'order.address.address_line_1' => 'required|string|max:255',
            'order.address.address_line_2' => 'nullable|string|max:255',
            'order.address.city' => 'required|string|max:85',
            'order.address.state_or_region' => 'nullable|string|max:85',
            'order.address.zip_or_postal_code' => 'nullable|string|max:85',
            'order.address.country' => 'required|string|max:2',
        ] : [];

        return [
            'order.first_name' => ['required', 'string', 'max:40'],
            'order.last_name' => ['required', 'string', 'max:40'],
            'order.questions' => new OrderQuestionRule($orderQuestions, $products),
            'order.email' => 'required|email',
            'order.email_confirmation' => 'required|email|same:order.email',
            'products.*.team' => ['nullable', 'array'],
            'products.*.team.mode' => ['required_with:products.*.team', 'in:create,join,same'],
            'products.*.team.name' => ['nullable', 'string', 'max:80'],
            'products.*.team.invite_code' => ['nullable', 'string', 'max:64'],
            'products.*.team.same_as' => ['nullable', 'integer', 'min:0'],
            'products' => [
                new ProductQuestionRule(
                    $productQuestions,
                    $products,
                    $eventSettings->getAttendeeDetailsCollectionMethod(),
                ),
                ...$this->waiverRules($eventSettings, $productQuestions, $products),
                ...$this->documentRules($eventSettings, $productQuestions, $products),
            ],
            ...$this->dayLicenceRules($eventSettings),
            ...$addressRules
        ];
    }

    /**
     * An order that carries day licences: the buyer acknowledges the federation's notice.
     */
    private function dayLicenceRules(EventSettingDomainObject $eventSettings): array
    {
        if (!$eventSettings->getDayLicenceEnabled()) {
            return [];
        }

        $hasLicence = $this->orderRepository
            ->loadRelation(OrderItemDomainObject::class)
            ->findByShortId((string)$this->route->parameter('order_short_id'))
            ?->getOrderItems()
            ?->contains(fn(OrderItemDomainObject $item) => $item->getProductType() === ProductType::LICENCE->name);

        return $hasLicence ? ['order.day_licence_acknowledged' => ['accepted']] : [];
    }

    /**
     * The waiver, when the event has one: every ticket's attendee signs it.
     */
    private function waiverRules(EventSettingDomainObject $eventSettings, Collection $productQuestions, Collection $products): array
    {
        if (trim(strip_tags((string)$eventSettings->getWaiverText())) === '') {
            return [];
        }

        $dateOfBirthQuestion = $productQuestions->first(
            fn(QuestionDomainObject $question) => $question->getPresetKey() === QuestionPresetKey::DATE_OF_BIRTH->value
        );

        return [new ProductWaiverRule(
            products: $products,
            event: $this->eventRepository->findById((int)$this->route->parameter('event_id')),
            dateOfBirthQuestionId: $dateOfBirthQuestion?->getId(),
            waiverService: $this->waiverService,
            signsAtCheckout: $this->signsAtCheckout($eventSettings),
        )];
    }

    /**
     * The organizer's documents linked to the event: each ticket's attendee signs the online ones.
     */
    private function documentRules(EventSettingDomainObject $eventSettings, Collection $productQuestions, Collection $products): array
    {
        $eventId = (int)$this->route->parameter('event_id');
        $documents = $this->documentRepository->findForEvent($eventId);

        if ($documents->isEmpty()) {
            return [];
        }

        $dateOfBirthQuestion = $productQuestions->first(
            fn(QuestionDomainObject $question) => $question->getPresetKey() === QuestionPresetKey::DATE_OF_BIRTH->value
        );

        return [new ProductDocumentsRule(
            documents: $documents,
            products: $products,
            event: $this->eventRepository->findById($eventId),
            dateOfBirthQuestionId: $dateOfBirthQuestion?->getId(),
            signingService: $this->documentSigningService,
            signsAtCheckout: $this->signsAtCheckout($eventSettings),
        )];
    }

    /**
     * Whether an attendee of this order signs at checkout: always, unless the event asks each
     * participant to sign for themselves (then only the tickets sent to the buyer's email).
     */
    private function signsAtCheckout(EventSettingDomainObject $eventSettings): \Closure
    {
        $buyerEmail = request()->input('order.email');

        return fn(array $attendee) => $this->signingPolicy->signsAtCheckout(
            $eventSettings,
            is_string($buyerEmail) ? $buyerEmail : null,
            is_string($attendee['email'] ?? null) ? $attendee['email'] : null,
        );
    }

    public function messages(): array
    {
        return [
            'order.first_name.max' => 'First name must be under 40 characters',
            'order.last_name.max' => 'Last name must be under 40 characters',
            'order.first_name.required' => __('First name is required'),
            'order.last_name.required' => __('Last name is required'),
            'order.email' => __('A valid email is required'),
            'order.email_confirmation.required' => __('Please confirm your email address'),
            'order.email_confirmation.same' => __('Email addresses do not match'),
            'order.day_licence_acknowledged.accepted' => __('Please acknowledge the day licence notice.'),
            'order.address.address_line_1.required' => __('Address line 1 is required'),
            'order.address.city.required' => __('City is required'),
            'order.address.zip_or_postal_code.required' => __('Zip or postal code is required'),
            'order.address.country.required' => __('Country is required'),
        ];
    }
}
