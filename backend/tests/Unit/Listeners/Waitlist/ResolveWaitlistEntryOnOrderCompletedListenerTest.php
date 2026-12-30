<?php

namespace Tests\Unit\Listeners\Waitlist;

use HiEvents\DomainObjects\OrderDomainObject;
use HiEvents\DomainObjects\Status\OrderStatus;
use HiEvents\DomainObjects\Status\WaitlistEntryStatus;
use HiEvents\DomainObjects\WaitlistEntryDomainObject;
use HiEvents\Events\OrderStatusChangedEvent;
use HiEvents\Listeners\Waitlist\ResolveWaitlistEntryOnOrderCompletedListener;
use HiEvents\Repository\Interfaces\ProductPriceRepositoryInterface;
use HiEvents\Repository\Interfaces\WaitlistEntryRepositoryInterface;
use Illuminate\Database\DatabaseManager;
use Mockery as m;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ResolveWaitlistEntryOnOrderCompletedListenerTest extends TestCase
{
    public static function takenStatuses(): array
    {
        return [
            'paid' => [OrderStatus::COMPLETED->name],
            'waiting for an Interac transfer' => [OrderStatus::AWAITING_OFFLINE_PAYMENT->name],
        ];
    }

    #[DataProvider('takenStatuses')]
    public function test_the_offer_is_used_once_the_order_is_placed(string $status): void
    {
        $entry = (new WaitlistEntryDomainObject())->setId(1)->setStatus(WaitlistEntryStatus::OFFERED->name);
        $repository = m::mock(WaitlistEntryRepositoryInterface::class);
        $repository->shouldReceive('findWhere')->once()->andReturn(collect([$entry]));
        $repository->shouldReceive('updateWhere')->once()->withArgs(
            fn(array $attributes, array $where) => $attributes['status'] === WaitlistEntryStatus::PURCHASED->name
                && $where['id'] === 1
        );
        $database = m::mock(DatabaseManager::class);
        $database->shouldReceive('transaction')->andReturnUsing(fn($callback) => $callback());

        (new ResolveWaitlistEntryOnOrderCompletedListener(
            $repository, m::mock(ProductPriceRepositoryInterface::class), $database,
        ))->handle(new OrderStatusChangedEvent((new OrderDomainObject())->setId(100)->setStatus($status)));

        $this->addToAssertionCount(m::getContainer()->mockery_getExpectationCount());
    }
}
