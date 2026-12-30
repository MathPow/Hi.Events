<?php

namespace HiEvents\Services\Domain\Product;

use Carbon\Carbon;
use HiEvents\Constants;
use HiEvents\DomainObjects\CapacityAssignmentDomainObject;
use HiEvents\DomainObjects\Enums\ProductType;
use HiEvents\DomainObjects\EventDomainObject;
use HiEvents\DomainObjects\ProductCategoryDomainObject;
use HiEvents\DomainObjects\ProductDomainObject;
use HiEvents\Repository\DTO\RecentTicketSalesDTO;
use HiEvents\Repository\Interfaces\OrderRepositoryInterface;
use HiEvents\Services\Domain\Product\DTO\AvailableProductQuantitiesDTO;
use Illuminate\Support\Collection;

/**
 * Says which tickets are « selling fast », from their real sales only: enough of them lately, to
 * enough different people, and at that pace, no more tickets soon and before the sales end.
 */
class SellingFastService
{
    public const WINDOW_DAYS = 7;

    public const STILL_SELLING_HOURS = 48;

    public const MIN_TICKETS = 10;

    public const MIN_BUYERS = 5;

    public const MAX_DAYS_TO_SELL_OUT = 14;

    public function __construct(
        private readonly OrderRepositoryInterface               $orderRepository,
        private readonly AvailableProductQuantitiesFetchService $availableQuantitiesService,
    )
    {
    }

    /**
     * @param Collection<EventDomainObject> $events With their product categories, products and prices
     */
    public function markSellingFast(Collection $events): void
    {
        $candidates = $events
            ->reject(fn(EventDomainObject $event) => $event->isCancelled() || $event->isEventInPast())
            ->mapWithKeys(fn(EventDomainObject $event) => [$event->getId() => $this->getTicketsOnSale($event)])
            ->filter(fn(Collection $tickets) => $tickets->isNotEmpty());

        if ($candidates->isEmpty()) {
            return;
        }

        $eventsById = $events->keyBy(fn(EventDomainObject $event) => $event->getId());

        $this->orderRepository
            ->getRecentTicketSales(
                eventIds: $candidates->keys()->all(),
                since: now()->subDays(self::WINDOW_DAYS),
                latestSince: now()->subHours(self::STILL_SELLING_HOURS),
            )
            ->filter(fn(RecentTicketSalesDTO $sales) => $this->hasEnoughSales($sales))
            ->groupBy(fn(RecentTicketSalesDTO $sales) => $sales->event_id)
            ->each(function (Collection $eventSales, int $eventId) use ($candidates, $eventsById) {
                $quantities = $this->availableQuantitiesService->getAvailableProductQuantities($eventId)->productQuantities;

                $eventSales->each(function (RecentTicketSalesDTO $sales) use ($candidates, $eventsById, $eventId, $quantities) {
                    $ticket = $candidates->get($eventId)
                        ->first(fn(ProductDomainObject $ticket) => $ticket->getId() === $sales->product_id);

                    $ticket?->setIsSellingFast($this->willSellOutSoon(
                        sales: $sales,
                        remaining: $this->getRemaining($sales->product_id, $quantities),
                        salesEnd: $this->getSalesEnd($ticket, $eventsById->get($eventId)),
                    ));
                });
            });
    }

    /**
     * @return Collection<ProductDomainObject>
     */
    private function getTicketsOnSale(EventDomainObject $event): Collection
    {
        return collect($event->getProductCategories())
            ->flatMap(fn(ProductCategoryDomainObject $category) => $category->getProducts() ?? [])
            ->filter(fn(ProductDomainObject $product) => $product->getProductType() === ProductType::TICKET->name
                && $product->isAvailable())
            ->values();
    }

    private function hasEnoughSales(RecentTicketSalesDTO $sales): bool
    {
        return $sales->quantity >= self::MIN_TICKETS
            && $sales->buyers >= self::MIN_BUYERS
            && $sales->latest_quantity > 0;
    }

    private function willSellOutSoon(RecentTicketSalesDTO $sales, ?int $remaining, ?Carbon $salesEnd): bool
    {
        if ($remaining === null || $remaining <= 0 || $salesEnd === null) {
            return false;
        }

        $daysToSellOut = $remaining / ($sales->quantity / self::WINDOW_DAYS);

        return $daysToSellOut <= self::MAX_DAYS_TO_SELL_OUT
            && $daysToSellOut <= now()->diffInSeconds($salesEnd, false) / Carbon::SECONDS_PER_MINUTE / Carbon::MINUTES_PER_HOUR / Carbon::HOURS_PER_DAY;
    }

    /**
     * Null when the ticket has no limit.
     *
     * @param Collection<AvailableProductQuantitiesDTO> $quantities
     */
    private function getRemaining(int $productId, Collection $quantities): ?int
    {
        $prices = $quantities->filter(fn(AvailableProductQuantitiesDTO $price) => $price->product_id === $productId);

        $limits = $prices
            ->flatMap(fn(AvailableProductQuantitiesDTO $price) => $price->capacities ?? [])
            ->map(fn(CapacityAssignmentDomainObject $capacity) => $capacity->getAvailableCapacity())
            ->push($prices->sum(fn(AvailableProductQuantitiesDTO $price) => $price->quantity_available));

        $remaining = $limits->min();

        return $remaining >= Constants::INFINITE ? null : $remaining;
    }

    private function getSalesEnd(ProductDomainObject $ticket, EventDomainObject $event): ?Carbon
    {
        return collect([$ticket->getSaleEndDate(), $event->getStartDate()])
            ->filter()
            ->map(fn(string $date) => Carbon::parse($date))
            ->min();
    }
}
