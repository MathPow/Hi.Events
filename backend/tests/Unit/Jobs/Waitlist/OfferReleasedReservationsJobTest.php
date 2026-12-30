<?php

namespace Tests\Unit\Jobs\Waitlist;

use HiEvents\DomainObjects\Enums\CapacityChangeDirection;
use HiEvents\Events\CapacityChangedEvent;
use HiEvents\Jobs\Waitlist\OfferReleasedReservationsJob;
use HiEvents\Repository\Interfaces\WaitlistEntryRepositoryInterface;
use HiEvents\Services\Domain\Waitlist\DTO\ReleasedProductDTO;
use Illuminate\Support\Facades\Event;
use Mockery as m;
use Tests\TestCase;

class OfferReleasedReservationsJobTest extends TestCase
{
    public function test_tells_the_waitlist_about_each_released_product(): void
    {
        Event::fake();
        $repository = m::mock(WaitlistEntryRepositoryInterface::class);
        $repository->shouldReceive('findAwaitedProductsReleasedSince')->once()
            ->andReturn(collect([new ReleasedProductDTO(eventId: 62, productId: 103)]));

        (new OfferReleasedReservationsJob())->handle($repository);

        Event::assertDispatchedTimes(CapacityChangedEvent::class, 1);
        Event::assertDispatched(CapacityChangedEvent::class, fn(CapacityChangedEvent $event) => $event->eventId === 62
            && $event->productId === 103
            && $event->direction === CapacityChangeDirection::INCREASED);
    }
}
