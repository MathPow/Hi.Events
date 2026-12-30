<?php

namespace Tests\Unit\Services\Application\Handlers\Event;

use HiEvents\DomainObjects\Status\EventStatus;
use HiEvents\Http\DTO\QueryParamsDTO;
use HiEvents\Repository\Interfaces\EventRepositoryInterface;
use HiEvents\Services\Application\Handlers\Event\GetUpcomingPublicEventsHandler;
use HiEvents\Services\Domain\Product\SellingFastService;
use Illuminate\Pagination\LengthAwarePaginator;
use Mockery as m;
use Tests\TestCase;

class GetUpcomingPublicEventsHandlerTest extends TestCase
{
    public function testHandleReturnsTheNextLiveEventsSoonestFirstAndEachSeriesOnce(): void
    {
        $repository = m::mock(EventRepositoryInterface::class);
        $events = new LengthAwarePaginator([], 0, GetUpcomingPublicEventsHandler::LIMIT);

        $repository->shouldReceive('loadRelation')->times(4)->andReturnSelf();
        $repository->shouldReceive('findEvents')
            ->once()
            ->withArgs(function (array $where, QueryParamsDTO $params) {
                return $where['status'] === EventStatus::LIVE->name
                    && is_callable($where[0])
                    && $where[1] === ['cancelled_at', 'null', null]
                    && $params->per_page === GetUpcomingPublicEventsHandler::LIMIT
                    && $params->sort_by === 'start_date'
                    && $params->sort_direction === 'asc'
                    && $params->query_params->get('eventsStatus') === 'upcoming'
                    && $params->query_params->get('onePerSeries') === true;
            })
            ->andReturn($events);

        $this->assertSame($events, (new GetUpcomingPublicEventsHandler($repository, $this->sellingFastService($events)))->handle());
    }

    /**
     * @dataProvider limitProvider
     */
    public function testHandleKeepsTheLimitBetweenOneAndTheMaximum(int $limit, int $expectedPerPage): void
    {
        $repository = m::mock(EventRepositoryInterface::class);
        $events = new LengthAwarePaginator([], 0, $expectedPerPage);

        $repository->shouldReceive('loadRelation')->andReturnSelf();
        $repository->shouldReceive('findEvents')
            ->once()
            ->withArgs(fn(array $where, QueryParamsDTO $params) => $params->per_page === $expectedPerPage)
            ->andReturn($events);

        $this->assertSame($events, (new GetUpcomingPublicEventsHandler($repository, $this->sellingFastService($events)))->handle($limit));
    }

    public static function limitProvider(): array
    {
        return [
            'the events directory' => [100, 100],
            'more than the maximum' => [500, GetUpcomingPublicEventsHandler::MAX_LIMIT],
            'zero' => [0, 1],
            'negative' => [-5, 1],
        ];
    }

    private function sellingFastService(LengthAwarePaginator $events): SellingFastService
    {
        $service = m::mock(SellingFastService::class);
        $service->shouldReceive('markSellingFast')->once()->with($events->getCollection());

        return $service;
    }

    protected function tearDown(): void
    {
        m::close();
        parent::tearDown();
    }
}
