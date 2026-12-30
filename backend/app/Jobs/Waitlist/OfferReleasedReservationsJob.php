<?php

namespace HiEvents\Jobs\Waitlist;

use HiEvents\DomainObjects\Enums\CapacityChangeDirection;
use HiEvents\Events\CapacityChangedEvent;
use HiEvents\Repository\Interfaces\WaitlistEntryRepositoryInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Un panier qui expire ou qu'on abandonne ne declenche rien: ses billets redeviennent libres sans que
 * la liste d'attente le sache. Ce passage la previent. La fenetre deborde de l'intervalle d'une minute
 * pour rattraper un passage manque; revoir le meme panier est sans effet, l'offre verifie les places.
 */
class OfferReleasedReservationsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private const WINDOW_MINUTES = 10;

    public function handle(WaitlistEntryRepositoryInterface $repository): void
    {
        $products = $repository->findAwaitedProductsReleasedSince(now()->subMinutes(self::WINDOW_MINUTES));

        foreach ($products as $product) {
            event(new CapacityChangedEvent(
                eventId: $product->eventId,
                direction: CapacityChangeDirection::INCREASED,
                productId: $product->productId,
            ));
        }
    }
}
