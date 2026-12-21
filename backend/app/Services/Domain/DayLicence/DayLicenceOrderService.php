<?php

declare(strict_types=1);

namespace HiEvents\Services\Domain\DayLicence;

use Carbon\CarbonInterface;
use HiEvents\DomainObjects\AttendeeDayLicenceDomainObject;
use HiEvents\DomainObjects\AttendeeDomainObject;
use HiEvents\DomainObjects\Enums\DayLicenceCategory;
use HiEvents\DomainObjects\Enums\ProductType;
use HiEvents\DomainObjects\Enums\QuestionPresetKey;
use HiEvents\DomainObjects\EventSettingDomainObject;
use HiEvents\DomainObjects\Generated\AttendeeDayLicenceDomainObjectAbstract;
use HiEvents\DomainObjects\Generated\AttendeeDomainObjectAbstract;
use HiEvents\DomainObjects\Generated\OrderItemDomainObjectAbstract;
use HiEvents\DomainObjects\Generated\QuestionDomainObjectAbstract;
use HiEvents\DomainObjects\OrderDomainObject;
use HiEvents\DomainObjects\OrderItemDomainObject;
use HiEvents\DomainObjects\ProductDomainObject;
use HiEvents\DomainObjects\Status\DayLicenceMembershipStatus;
use HiEvents\Helper\Currency;
use HiEvents\Repository\Interfaces\AttendeeDayLicenceRepositoryInterface;
use HiEvents\Repository\Interfaces\AttendeeRepositoryInterface;
use HiEvents\Repository\Interfaces\EventRepositoryInterface;
use HiEvents\Repository\Interfaces\OrderItemRepositoryInterface;
use HiEvents\Repository\Interfaces\OrderRepositoryInterface;
use HiEvents\Repository\Interfaces\QuestionRepositoryInterface;
use HiEvents\Services\Application\Handlers\Order\DTO\CompleteOrderProductDataDTO;
use HiEvents\Services\Domain\Order\OrderManagementService;
use HiEvents\Services\Domain\Waiver\WaiverService;
use HiEvents\Services\Infrastructure\Membership\DTO\MembershipLookupDTO;
use HiEvents\Services\Infrastructure\Membership\MembershipVerifierInterface;
use Illuminate\Support\Collection;

/**
 * The day licences of an order of a sanctioned event: one per ticket's participant, shown as
 * its own lines in the cart. Until the participants are known every paid ticket is charged a
 * licence; once they are, each one's age and membership decide (attendee_day_licences).
 */
class DayLicenceOrderService
{
    public function __construct(
        private readonly DayLicencePricingService              $pricingService,
        private readonly DayLicenceProductService              $productService,
        private readonly AttendeeDayLicenceRepositoryInterface $licenceRepository,
        private readonly AttendeeRepositoryInterface           $attendeeRepository,
        private readonly OrderRepositoryInterface              $orderRepository,
        private readonly OrderItemRepositoryInterface          $orderItemRepository,
        private readonly QuestionRepositoryInterface           $questionRepository,
        private readonly EventRepositoryInterface              $eventRepository,
        private readonly OrderManagementService                $orderManagementService,
        private readonly WaiverService                         $waiverService,
        private readonly MembershipVerifierInterface           $membershipVerifier,
    )
    {
    }

    /**
     * Adds the licence lines that go with the tickets of $orderItems, and returns all the lines.
     *
     * @param Collection<OrderItemDomainObject> $orderItems The order's lines, without any licence.
     * @return Collection<OrderItemDomainObject>
     */
    public function addLicenceItems(
        OrderDomainObject         $order,
        ?EventSettingDomainObject $eventSettings,
        Collection                $orderItems,
    ): Collection
    {
        if (!$eventSettings?->getDayLicenceEnabled()) {
            return $orderItems;
        }

        $tickets = $orderItems->filter(
            fn(OrderItemDomainObject $item) => $item->getProductType() === ProductType::TICKET->name
        );

        $product = $tickets->isEmpty() ? null : $this->productService->findForEvent($order->getEventId());

        if ($product === null) {
            return $orderItems;
        }

        $participants = $this->licenceRepository
            ->findWhere([AttendeeDayLicenceDomainObjectAbstract::ORDER_ID => $order->getId()])
            ->groupBy(fn(AttendeeDayLicenceDomainObject $licence) => $licence->getProductPriceId());

        $charged = 0;
        $free = 0;

        foreach ($tickets as $ticket) {
            /** @var Collection<AttendeeDayLicenceDomainObject> $known */
            $known = $participants->get($ticket->getProductPriceId(), collect());

            $members = min($ticket->getQuantity(), $known->filter(
                fn(AttendeeDayLicenceDomainObject $licence) => $this->isMember($licence)
            )->count());
            $licensed = $ticket->getQuantity() - $members;

            $children = min($licensed, $known->filter(
                fn(AttendeeDayLicenceDomainObject $licence) => !$this->isMember($licence) && $licence->getIsUnderFreeAge()
            )->count());

            $freeHere = $ticket->getPrice() > 0 ? $children : $licensed;

            $free += $freeHere;
            $charged += $licensed - $freeHere;
        }

        foreach ([[DayLicenceCategory::STANDARD, $charged], [DayLicenceCategory::FREE_REGISTRATION, $free]] as [$category, $quantity]) {
            if ($quantity > 0) {
                $orderItems->push($this->orderRepository->addOrderItem(
                    $this->licenceItem($order, $product, $category, $quantity)
                ));
            }
        }

        return $orderItems;
    }

    /**
     * Once the buyer has given the participants: records each one's licence, and reprices the
     * order's licence lines to match. Returns the order with its new totals, or null when the
     * event sells no licence.
     *
     * @param Collection<CompleteOrderProductDataDTO> $submittedProducts
     */
    public function syncParticipants(
        OrderDomainObject        $order,
        EventSettingDomainObject $eventSettings,
        Collection               $submittedProducts,
        ?CarbonInterface         $acknowledgedAt,
    ): ?OrderDomainObject
    {
        if (!$eventSettings->getDayLicenceEnabled()) {
            return null;
        }

        $items = $order->getOrderItems() ?? collect();

        $ticketPrices = $items
            ->filter(fn(OrderItemDomainObject $item) => $item->getProductType() === ProductType::TICKET->name)
            ->mapWithKeys(fn(OrderItemDomainObject $item) => [$item->getProductPriceId() => $item->getPrice()]);

        if ($ticketPrices->isEmpty() || $this->productService->findForEvent($order->getEventId()) === null) {
            return null;
        }

        $this->licenceRepository->deleteWhere([AttendeeDayLicenceDomainObjectAbstract::ORDER_ID => $order->getId()]);

        $this->licenceRepository->insert(
            $this->licenceRows($order, $ticketPrices, $submittedProducts, $acknowledgedAt)
        );

        $this->orderItemRepository->deleteWhere([
            OrderItemDomainObjectAbstract::ORDER_ID => $order->getId(),
            OrderItemDomainObjectAbstract::PRODUCT_TYPE => ProductType::LICENCE->name,
        ]);

        $withLicences = $this->addLicenceItems(
            $order,
            $eventSettings,
            $items->reject(fn(OrderItemDomainObject $item) => $item->getProductType() === ProductType::LICENCE->name)->values(),
        );

        return $this->orderManagementService->updateOrderTotals($order, $withLicences);
    }

    /**
     * One row per ticket's attendee. The attendees were just inserted in the order of the
     * submitted tickets, so they pair up by position.
     *
     * @param Collection<int, float> $ticketPrices Price paid, by ticket price ID.
     * @param Collection<CompleteOrderProductDataDTO> $submittedProducts
     */
    private function licenceRows(
        OrderDomainObject $order,
        Collection        $ticketPrices,
        Collection        $submittedProducts,
        ?CarbonInterface  $acknowledgedAt,
    ): array
    {
        $attendees = $this->attendeeRepository
            ->findWhere([AttendeeDomainObjectAbstract::ORDER_ID => $order->getId()])
            ->sortBy(fn(AttendeeDomainObject $attendee) => $attendee->getId())
            ->values();

        $submittedTickets = $submittedProducts
            ->filter(fn(CompleteOrderProductDataDTO $product) => $ticketPrices->has($product->product_price_id))
            ->values();

        $event = $this->eventRepository->findById($order->getEventId());
        $dateOfBirthQuestionId = $this->questionRepository->findFirstWhere([
            QuestionDomainObjectAbstract::EVENT_ID => $order->getEventId(),
            QuestionDomainObjectAbstract::PRESET_KEY => QuestionPresetKey::DATE_OF_BIRTH->value,
        ])?->getId();

        $now = now()->toDateTimeString();
        $rows = [];

        foreach ($attendees as $index => $attendee) {
            /** @var CompleteOrderProductDataDTO|null $submitted */
            $submitted = $submittedTickets->get($index);
            $submitted = $submitted?->product_price_id === $attendee->getProductPriceId() ? $submitted : null;

            $dateOfBirth = $submitted ? $this->dateOfBirth($submitted, $dateOfBirthQuestionId) : null;

            $membership = $this->membershipVerifier->verify(new MembershipLookupDTO(
                firstName: $attendee->getFirstName(),
                lastName: $attendee->getLastName(),
                email: $attendee->getEmail(),
                dateOfBirth: $dateOfBirth,
            ));

            $isUnderFreeAge = $this->waiverService->isUnderAgeOnEventDay(
                $dateOfBirth,
                $event,
                $this->pricingService->freeUnderAge(),
            );

            $category = $this->pricingService->category(
                isMember: $membership->isMember(),
                isUnderFreeAge: $isUnderFreeAge,
                isFreeRegistration: (float)$ticketPrices->get($attendee->getProductPriceId()) <= 0,
            );

            $rows[] = [
                AttendeeDayLicenceDomainObjectAbstract::EVENT_ID => $order->getEventId(),
                AttendeeDayLicenceDomainObjectAbstract::ORDER_ID => $order->getId(),
                AttendeeDayLicenceDomainObjectAbstract::ATTENDEE_ID => $attendee->getId(),
                AttendeeDayLicenceDomainObjectAbstract::PRODUCT_PRICE_ID => $attendee->getProductPriceId(),
                AttendeeDayLicenceDomainObjectAbstract::CATEGORY => $category->name,
                AttendeeDayLicenceDomainObjectAbstract::MEMBERSHIP_STATUS => $membership->status->name,
                AttendeeDayLicenceDomainObjectAbstract::MEMBERSHIP_REFERENCE => $membership->reference,
                AttendeeDayLicenceDomainObjectAbstract::IS_UNDER_FREE_AGE => $isUnderFreeAge,
                AttendeeDayLicenceDomainObjectAbstract::AMOUNT => $this->pricingService->unitPrice($category),
                AttendeeDayLicenceDomainObjectAbstract::TAX => $this->pricingService->unitTax($category),
                AttendeeDayLicenceDomainObjectAbstract::ACKNOWLEDGED_AT => $acknowledgedAt?->toDateTimeString(),
                AttendeeDayLicenceDomainObjectAbstract::CREATED_AT => $now,
                AttendeeDayLicenceDomainObjectAbstract::UPDATED_AT => $now,
            ];
        }

        return $rows;
    }

    private function dateOfBirth(CompleteOrderProductDataDTO $submitted, ?int $questionId): ?string
    {
        foreach ($submitted->questions ?? [] as $question) {
            if ($questionId !== null && (int)$question->question_id === $questionId) {
                $answer = $question->response['answer'] ?? null;

                if (is_string($answer) && $answer !== '') {
                    return $answer;
                }
            }
        }

        return $submitted->document_birth_date;
    }

    private function isMember(AttendeeDayLicenceDomainObject $licence): bool
    {
        return $licence->getMembershipStatus() === DayLicenceMembershipStatus::MEMBER->name;
    }

    private function licenceItem(
        OrderDomainObject   $order,
        ProductDomainObject $product,
        DayLicenceCategory  $category,
        int                 $quantity,
    ): array
    {
        $price = $this->pricingService->unitPrice($category);
        $rollup = $this->pricingService->taxRollup($category, $quantity);
        $tax = Currency::round((float)array_sum(array_column($rollup['taxes'] ?? [], 'value')));
        $total = Currency::round($price * $quantity);

        return [
            OrderItemDomainObjectAbstract::ORDER_ID => $order->getId(),
            OrderItemDomainObjectAbstract::PRODUCT_ID => $product->getId(),
            OrderItemDomainObjectAbstract::PRODUCT_PRICE_ID => $this->productService->priceId($product, $category->isCharged()),
            OrderItemDomainObjectAbstract::PRODUCT_TYPE => ProductType::LICENCE->name,
            OrderItemDomainObjectAbstract::ITEM_NAME => $category->isCharged()
                ? __('Day Licence (Athlétisme Québec)')
                : __('Day Licence (Athlétisme Québec), free'),
            OrderItemDomainObjectAbstract::QUANTITY => $quantity,
            OrderItemDomainObjectAbstract::PRICE => $price,
            OrderItemDomainObjectAbstract::PRICE_BEFORE_DISCOUNT => $price,
            OrderItemDomainObjectAbstract::TOTAL_BEFORE_ADDITIONS => $total,
            OrderItemDomainObjectAbstract::TOTAL_TAX => $tax,
            OrderItemDomainObjectAbstract::TOTAL_SERVICE_FEE => 0,
            OrderItemDomainObjectAbstract::TOTAL_GROSS => Currency::round($total + $tax),
            OrderItemDomainObjectAbstract::TAXES_AND_FEES_ROLLUP => $rollup,
        ];
    }
}
