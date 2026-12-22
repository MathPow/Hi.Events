<?php

namespace Tests\Unit\Services\Domain\DayLicence;

use HiEvents\DomainObjects\AttendeeDayLicenceDomainObject;
use HiEvents\DomainObjects\Enums\ProductType;
use HiEvents\DomainObjects\EventSettingDomainObject;
use HiEvents\DomainObjects\OrderDomainObject;
use HiEvents\DomainObjects\OrderItemDomainObject;
use HiEvents\DomainObjects\ProductDomainObject;
use HiEvents\DomainObjects\ProductPriceDomainObject;
use HiEvents\DomainObjects\Status\DayLicenceMembershipStatus;
use HiEvents\Repository\Interfaces\AttendeeDayLicenceRepositoryInterface;
use HiEvents\Repository\Interfaces\AttendeeRepositoryInterface;
use HiEvents\Repository\Interfaces\EventRepositoryInterface;
use HiEvents\Repository\Interfaces\OrderItemRepositoryInterface;
use HiEvents\Repository\Interfaces\OrderRepositoryInterface;
use HiEvents\Repository\Interfaces\QuestionRepositoryInterface;
use HiEvents\Services\Domain\DayLicence\DayLicenceAssessmentService;
use HiEvents\Services\Domain\DayLicence\DayLicenceOrderService;
use HiEvents\Services\Domain\DayLicence\DayLicencePricingService;
use HiEvents\Services\Domain\DayLicence\DayLicenceProductService;
use HiEvents\Services\Domain\Order\OrderManagementService;
use HiEvents\Services\Domain\Waiver\WaiverService;
use HiEvents\Services\Infrastructure\Membership\UnavailableMembershipVerifier;
use Illuminate\Support\Collection;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;

class DayLicenceOrderServiceTest extends TestCase
{
    private const CHARGED_PRICE_ID = 91;
    private const FREE_PRICE_ID = 92;

    private OrderRepositoryInterface|MockInterface $orderRepository;
    private AttendeeDayLicenceRepositoryInterface|MockInterface $licenceRepository;
    private DayLicenceProductService|MockInterface $productService;
    private DayLicenceOrderService $service;
    private array $added = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->orderRepository = Mockery::mock(OrderRepositoryInterface::class);
        $this->orderRepository->shouldReceive('addOrderItem')->andReturnUsing(function (array $data) {
            $this->added[] = $data;

            return (new OrderItemDomainObject())
                ->setProductType($data['product_type'])
                ->setQuantity($data['quantity'])
                ->setTotalGross($data['total_gross']);
        });

        $this->licenceRepository = Mockery::mock(AttendeeDayLicenceRepositoryInterface::class);
        $this->licenceRepository->shouldReceive('findWhere')->andReturn(collect())->byDefault();

        $product = (new ProductDomainObject())->setId(7)->setProductPrices(collect([
            (new ProductPriceDomainObject())->setId(self::CHARGED_PRICE_ID)->setPrice(5.0),
            (new ProductPriceDomainObject())->setId(self::FREE_PRICE_ID)->setPrice(0.0),
        ]));

        $this->productService = Mockery::mock(DayLicenceProductService::class)->makePartial();
        $this->productService->shouldReceive('findForEvent')->andReturn($product)->byDefault();

        $this->service = new DayLicenceOrderService(
            new DayLicencePricingService(config()),
            $this->productService,
            $this->licenceRepository,
            Mockery::mock(AttendeeRepositoryInterface::class),
            $this->orderRepository,
            Mockery::mock(OrderItemRepositoryInterface::class),
            Mockery::mock(QuestionRepositoryInterface::class),
            Mockery::mock(EventRepositoryInterface::class),
            Mockery::mock(OrderManagementService::class),
            Mockery::mock(WaiverService::class),
            new DayLicenceAssessmentService(new DayLicencePricingService(config()), new UnavailableMembershipVerifier()),
        );
    }

    public function testAnEventWithoutTheLicenceGetsNoLine(): void
    {
        $items = $this->service->addLicenceItems($this->order(), $this->settings(false), collect([$this->ticket(1, 2, 40.0)]));

        $this->assertCount(1, $items);
        $this->assertSame([], $this->added);
    }

    public function testMerchandiseAloneCarriesNoLicence(): void
    {
        $merch = (new OrderItemDomainObject())->setProductType(ProductType::GENERAL->name)->setQuantity(3)->setPrice(20.0)->setProductPriceId(5);

        $this->service->addLicenceItems($this->order(), $this->settings(), collect([$merch]));

        $this->assertSame([], $this->added);
    }

    public function testEveryPaidTicketIsChargedALicenceUntilParticipantsAreKnown(): void
    {
        $items = $this->service->addLicenceItems($this->order(), $this->settings(), collect([$this->ticket(1, 2, 40.0)]));

        $this->assertCount(2, $items);
        $this->assertCount(1, $this->added);
        $this->assertSame(ProductType::LICENCE->name, $this->added[0]['product_type']);
        $this->assertSame(self::CHARGED_PRICE_ID, $this->added[0]['product_price_id']);
        $this->assertSame(2, $this->added[0]['quantity']);
        $this->assertSame(10.0, $this->added[0]['total_before_additions']);
        $this->assertSame(1.5, $this->added[0]['total_tax']);
        $this->assertSame(11.5, $this->added[0]['total_gross']);
        $this->assertSame(0, $this->added[0]['total_service_fee']);
    }

    public function testAFreeRegistrationShowsTheLicenceAtZero(): void
    {
        $this->service->addLicenceItems($this->order(), $this->settings(), collect([
            $this->ticket(1, 1, 40.0),
            $this->ticket(2, 3, 0.0),
        ]));

        $this->assertCount(2, $this->added);
        $this->assertSame([1, 3], array_column($this->added, 'quantity'));
        $this->assertSame([5.75, 0.0], array_column($this->added, 'total_gross'));
        $this->assertSame(self::FREE_PRICE_ID, $this->added[1]['product_price_id']);
    }

    public function testKnownChildrenAreFreeAndMembersGetNoLine(): void
    {
        $this->licenceRepository->shouldReceive('findWhere')->andReturn(collect([
            $this->participant(1, underFreeAge: true),
            $this->participant(1, member: true),
            $this->participant(1),
            // A child who is also a member is exempt, not a free licence.
            $this->participant(1, underFreeAge: true, member: true),
        ]));

        $this->service->addLicenceItems($this->order(), $this->settings(), collect([$this->ticket(1, 4, 40.0)]));

        $this->assertSame([1, 1], array_column($this->added, 'quantity'));
        $this->assertSame([5.75, 0.0], array_column($this->added, 'total_gross'));
    }

    private function order(): OrderDomainObject
    {
        return (new OrderDomainObject())->setId(1)->setEventId(10);
    }

    private function settings(bool $enabled = true): EventSettingDomainObject
    {
        return (new EventSettingDomainObject())->setDayLicenceEnabled($enabled);
    }

    private function ticket(int $priceId, int $quantity, float $price): OrderItemDomainObject
    {
        return (new OrderItemDomainObject())
            ->setProductType(ProductType::TICKET->name)
            ->setProductPriceId($priceId)
            ->setQuantity($quantity)
            ->setPrice($price);
    }

    private function participant(int $priceId, bool $underFreeAge = false, bool $member = false): AttendeeDayLicenceDomainObject
    {
        return (new AttendeeDayLicenceDomainObject())
            ->setProductPriceId($priceId)
            ->setIsUnderFreeAge($underFreeAge)
            ->setMembershipStatus(($member ? DayLicenceMembershipStatus::MEMBER : DayLicenceMembershipStatus::UNVERIFIED)->name);
    }
}
