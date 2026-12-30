<?php

namespace HiEvents\Listeners\Waitlist;

use Carbon\Carbon;
use HiEvents\DomainObjects\Status\OrderStatus;
use HiEvents\DomainObjects\Status\WaitlistEntryStatus;
use HiEvents\DomainObjects\WaitlistEntryDomainObject;
use HiEvents\Events\OrderStatusChangedEvent;
use HiEvents\DomainObjects\Enums\CapacityChangeDirection;
use HiEvents\Events\CapacityChangedEvent;
use HiEvents\Repository\Interfaces\ProductPriceRepositoryInterface;
use HiEvents\Repository\Interfaces\WaitlistEntryRepositoryInterface;
use Illuminate\Database\DatabaseManager;

class ResolveWaitlistEntryOnOrderCompletedListener
{
    public function __construct(
        private readonly WaitlistEntryRepositoryInterface $waitlistEntryRepository,
        private readonly ProductPriceRepositoryInterface  $productPriceRepository,
        private readonly DatabaseManager                  $databaseManager,
    )
    {
    }

    public function handle(OrderStatusChangedEvent $event): void
    {
        $order = $event->order;

        // Une commande hors ligne tient deja sa place: sans ca, l'offre expirerait en attendant le virement.
        if (in_array($order->getStatus(), [
            OrderStatus::COMPLETED->name,
            OrderStatus::AWAITING_OFFLINE_PAYMENT->name,
        ], true)) {
            $this->resolveByOrderId($order->getId());
            return;
        }

        if ($order->getStatus() === OrderStatus::CANCELLED->name) {
            $this->revertOfferedEntriesByOrderId($order->getId());
        }
    }

    private function resolveByOrderId(int $orderId): void
    {
        $this->databaseManager->transaction(function () use ($orderId) {
            $entries = $this->waitlistEntryRepository->findWhere([
                'order_id' => $orderId,
                ['status', 'in', [WaitlistEntryStatus::OFFERED->name]],
            ]);

            foreach ($entries as $entry) {
                $this->markAsPurchased($entry);
            }
        });
    }

    private function revertOfferedEntriesByOrderId(int $orderId): void
    {
        $capacityEvents = [];

        $this->databaseManager->transaction(function () use ($orderId, &$capacityEvents) {
            $entries = $this->waitlistEntryRepository->findWhere([
                'order_id' => $orderId,
                ['status', 'in', [WaitlistEntryStatus::OFFERED->name]],
            ]);

            foreach ($entries as $entry) {
                $this->revertToWaiting($entry);

                $productPrice = $this->productPriceRepository->findById($entry->getProductPriceId());
                $capacityEvents[] = new CapacityChangedEvent(
                    eventId: $entry->getEventId(),
                    direction: CapacityChangeDirection::INCREASED,
                    productId: $productPrice->getProductId(),
                    productPriceId: $entry->getProductPriceId(),
                );
            }
        });

        foreach ($capacityEvents as $capacityEvent) {
            event($capacityEvent);
        }
    }

    private function markAsPurchased(WaitlistEntryDomainObject $entry): void
    {
        $this->waitlistEntryRepository->updateWhere(
            attributes: [
                'status' => WaitlistEntryStatus::PURCHASED->name,
                'purchased_at' => Carbon::now()->toDateTimeString(),
            ],
            where: [
                'id' => $entry->getId(),
                'status' => WaitlistEntryStatus::OFFERED->name,
            ],
        );
    }

    private function revertToWaiting(WaitlistEntryDomainObject $entry): void
    {
        $this->waitlistEntryRepository->updateWhere(
            attributes: [
                'status' => WaitlistEntryStatus::WAITING->name,
                'order_id' => null,
                'offered_at' => null,
                'offer_expires_at' => null,
                'offer_token' => null,
            ],
            where: [
                'id' => $entry->getId(),
                'status' => WaitlistEntryStatus::OFFERED->name,
            ],
        );
    }
}
