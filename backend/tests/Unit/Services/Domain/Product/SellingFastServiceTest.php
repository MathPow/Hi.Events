<?php

namespace Tests\Unit\Services\Domain\Product;

use Carbon\Carbon;
use HiEvents\Constants;
use HiEvents\DomainObjects\CapacityAssignmentDomainObject;
use HiEvents\DomainObjects\Enums\ProductPriceType;
use HiEvents\DomainObjects\Enums\ProductType;
use HiEvents\DomainObjects\EventDomainObject;
use HiEvents\DomainObjects\ProductCategoryDomainObject;
use HiEvents\DomainObjects\ProductDomainObject;
use HiEvents\DomainObjects\ProductPriceDomainObject;
use HiEvents\Repository\DTO\RecentTicketSalesDTO;
use HiEvents\Repository\Interfaces\OrderRepositoryInterface;
use HiEvents\Services\Domain\Product\AvailableProductQuantitiesFetchService;
use HiEvents\Services\Domain\Product\DTO\AvailableProductQuantitiesDTO;
use HiEvents\Services\Domain\Product\DTO\AvailableProductQuantitiesResponseDTO;
use HiEvents\Services\Domain\Product\SellingFastService;
use Mockery as m;
use Tests\TestCase;

class SellingFastServiceTest extends TestCase
{
    private OrderRepositoryInterface $orderRepository;
    private AvailableProductQuantitiesFetchService $quantitiesService;
    private SellingFastService $service;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-06-01 12:00:00');
        $this->orderRepository = m::mock(OrderRepositoryInterface::class);
        $this->quantitiesService = m::mock(AvailableProductQuantitiesFetchService::class);
        $this->service = new SellingFastService($this->orderRepository, $this->quantitiesService);
    }

    /**
     * @dataProvider salesProvider
     */
    public function testATicketSellsFastOnlyWhenItsRealSalesSaySo(
        bool    $expected,
        int     $quantity = 14,
        int     $buyers = 5,
        int     $latest = 1,
        int     $remaining = 28,
        string  $eventStart = '2026-08-01 12:00:00',
        ?string $saleEnd = null,
        ?int    $capacityLeft = null,
    ): void
    {
        $ticket = $this->ticket()->setSaleEndDate($saleEnd);
        $capacities = $capacityLeft === null ? collect() : collect([
            (new CapacityAssignmentDomainObject())->setCapacity(100)->setUsedCapacity(100 - $capacityLeft),
        ]);

        $this->sales(new RecentTicketSalesDTO(1, 7, $quantity, $buyers, $latest));
        $this->quantitiesService->shouldReceive('getAvailableProductQuantities')->with(1)->andReturn(
            new AvailableProductQuantitiesResponseDTO(productQuantities: collect([
                $this->quantity(productId: 7, available: $remaining, capacities: $capacities),
                $this->quantity(productId: 8, available: 1),
            ])),
        );

        $this->service->markSellingFast(collect([$this->event($ticket, $eventStart)]));

        $this->assertSame($expected, $ticket->isSellingFast());
    }

    public static function salesProvider(): array
    {
        return [
            'sold out in exactly 14 days at this pace' => ['expected' => true],
            'sold out in more than 14 days' => ['expected' => false, 'remaining' => 29],
            'ten tickets are enough' => ['expected' => true, 'quantity' => 10, 'remaining' => 20],
            'too few tickets' => ['expected' => false, 'quantity' => 9, 'remaining' => 1],
            'too few buyers' => ['expected' => false, 'buyers' => 4],
            'nothing sold in the last 48 hours' => ['expected' => false, 'latest' => 0],
            'no limit' => ['expected' => false, 'remaining' => Constants::INFINITE],
            'nothing left' => ['expected' => false, 'remaining' => 0],
            'no limit but a shared capacity nearly full' => ['expected' => true, 'remaining' => Constants::INFINITE, 'capacityLeft' => 20],
            'the event starts first' => ['expected' => false, 'eventStart' => '2026-06-08 12:00:00'],
            'the sales end first' => ['expected' => false, 'saleEnd' => '2026-06-08 12:00:00'],
            'sold out just before the sales end' => ['expected' => true, 'saleEnd' => '2026-06-15 13:00:00'],
        ];
    }

    public function testThePagesWithNothingToSellAskForNothing(): void
    {
        $this->orderRepository->shouldNotReceive('getRecentTicketSales');

        $this->service->markSellingFast(collect([
            $this->event($this->ticket()->setProductType(ProductType::GENERAL->name)),
            $this->event($this->ticket()->setSaleEndDate('2026-05-01 12:00:00')),
            $this->event($this->ticket()->setIsHidden(true)),
            $this->event($this->ticket(), '2026-05-01 12:00:00'),
            $this->event($this->ticket())->setCancelledAt('2026-05-30 12:00:00'),
        ]));

        $this->addToAssertionCount(1);
    }

    public function testItLooksAtTheLastSevenDaysAndTheLast48Hours(): void
    {
        $this->orderRepository->shouldReceive('getRecentTicketSales')
            ->once()
            ->withArgs(fn(array $eventIds, Carbon $since, Carbon $latestSince) => $eventIds === [1]
                && $since->toDateTimeString() === '2026-05-25 12:00:00'
                && $latestSince->toDateTimeString() === '2026-05-30 12:00:00')
            ->andReturn(collect());
        $this->quantitiesService->shouldNotReceive('getAvailableProductQuantities');

        $ticket = $this->ticket();
        $this->service->markSellingFast(collect([$this->event($ticket)]));

        $this->assertFalse($ticket->isSellingFast());
    }

    private function sales(RecentTicketSalesDTO $sales): void
    {
        $this->orderRepository->shouldReceive('getRecentTicketSales')->once()->andReturn(collect([$sales]));
    }

    private function quantity(int $productId, int $available, mixed $capacities = null): AvailableProductQuantitiesDTO
    {
        return new AvailableProductQuantitiesDTO(
            product_id: $productId,
            price_id: $productId,
            product_title: 'Billet',
            price_label: null,
            quantity_available: $available,
            quantity_reserved: 0,
            initial_quantity_available: null,
            capacities: $capacities ?? collect(),
        );
    }

    private function ticket(): ProductDomainObject
    {
        return (new ProductDomainObject())
            ->setId(7)
            ->setType(ProductPriceType::PAID->name)
            ->setProductType(ProductType::TICKET->name)
            ->setIsHidden(false)
            ->setProductPrices(collect([(new ProductPriceDomainObject())->setId(7)->setPrice(20.0)->setQuantitySold(0)]));
    }

    private function event(ProductDomainObject $ticket, string $start = '2026-08-01 12:00:00'): EventDomainObject
    {
        $category = new ProductCategoryDomainObject();
        $category->setProducts(collect([$ticket]));

        return (new EventDomainObject())
            ->setId(1)
            ->setTimezone('America/Toronto')
            ->setStartDate($start)
            ->setProductCategories(collect([$category]));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        m::close();
        parent::tearDown();
    }
}
