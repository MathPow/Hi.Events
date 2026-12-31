<?php

namespace Tests\Unit\Services\Domain\Product;

use HiEvents\DomainObjects\Enums\ImageType;
use HiEvents\DomainObjects\Enums\TeamType;
use HiEvents\DomainObjects\Enums\ProductPriceType;
use HiEvents\DomainObjects\Enums\ProductType;
use HiEvents\DomainObjects\EventDomainObject;
use HiEvents\DomainObjects\ImageDomainObject;
use HiEvents\DomainObjects\OrganizerSettingDomainObject;
use HiEvents\DomainObjects\ProductCategoryDomainObject;
use HiEvents\DomainObjects\ProductDomainObject;
use HiEvents\DomainObjects\ProductPriceDomainObject;
use HiEvents\DomainObjects\TaxAndFeesDomainObject;
use HiEvents\Exceptions\ProductReuseException;
use HiEvents\Repository\Interfaces\ImageRepositoryInterface;
use HiEvents\Repository\Interfaces\OrganizerSettingsRepositoryInterface;
use HiEvents\Repository\Interfaces\ProductCategoryRepositoryInterface;
use HiEvents\Services\Domain\Product\CreateProductService;
use HiEvents\Services\Domain\Product\DTO\ReusableProductDTO;
use HiEvents\Services\Domain\Product\DTO\ReusedPriceDTO;
use HiEvents\Services\Domain\Product\DTO\ReusedProductDTO;
use HiEvents\Services\Domain\Product\ReusableProductFetchService;
use HiEvents\Services\Domain\Product\ReuseProductsService;
use Illuminate\Database\DatabaseManager;
use Mockery as m;
use Tests\TestCase;

class ReuseProductsServiceTest extends TestCase
{
    private ReusableProductFetchService $fetchService;
    private CreateProductService $createProductService;
    private OrganizerSettingsRepositoryInterface $organizerSettingsRepository;
    private ImageRepositoryInterface $imageRepository;
    private ReuseProductsService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fetchService = m::mock(ReusableProductFetchService::class);
        $this->createProductService = m::mock(CreateProductService::class);
        $this->organizerSettingsRepository = m::mock(OrganizerSettingsRepositoryInterface::class);

        $this->imageRepository = m::mock(ImageRepositoryInterface::class);

        $categoryRepository = m::mock(ProductCategoryRepositoryInterface::class);
        $categoryRepository->shouldReceive('findWhere')->with(['event_id' => 20])->andReturn(collect([
            (new ProductCategoryDomainObject())->setId(9)->setOrder(2),
            (new ProductCategoryDomainObject())->setId(8)->setOrder(1),
        ]));

        $databaseManager = m::mock(DatabaseManager::class);
        $databaseManager->shouldReceive('transaction')->andReturnUsing(fn($callback) => $callback());

        $this->service = new ReuseProductsService(
            $this->fetchService,
            $this->createProductService,
            $categoryRepository,
            $this->organizerSettingsRepository,
            $this->imageRepository,
            $databaseManager,
        );
    }

    public function testTheCopyKeepsTheProductAndStartsItsSalesAfresh(): void
    {
        $this->reusable($this->cap());

        $copy = $this->reuse([new ReusedPriceDTO(id: 71, price: 35.0, quantity: 40)], expectedTaxes: [1]);

        $this->assertSame(20, $copy->getEventId());
        $this->assertSame(8, $copy->getProductCategoryId());
        $this->assertSame('Casquette', $copy->getTitle());
        $this->assertSame('<p>Brodée</p>', $copy->getDescription());
        $this->assertSame(ProductType::GENERAL->name, $copy->getProductType());
        $this->assertNull($copy->getSaleStartDate());
        $this->assertNull($copy->getSaleEndDate());
        $this->assertFalse($copy->getIsHidden());

        $price = $copy->getProductPrices()->sole();
        $this->assertSame(35.0, $price->getPrice());
        $this->assertSame(40, $price->getInitialQuantityAvailable());
        $this->assertNull($price->getSaleEndDate());
        $this->assertNull($price->getBibNumberStart());
    }

    public function testATeamTicketStaysOne(): void
    {
        $this->reusable($this->cap()->setTeamType(TeamType::RELAY->name)->setTeamSize(4));

        $copy = $this->reuse([new ReusedPriceDTO(id: 71, price: 30.0, quantity: 5)], expectedTaxes: [1]);

        $this->assertSame(TeamType::RELAY->name, $copy->getTeamType());
        $this->assertSame(4, $copy->getTeamSize());
    }

    public function testThePhotoComesAlong(): void
    {
        $this->reusable($this->cap()->setImages(collect([
            (new ImageDomainObject())
                ->setId(50)
                ->setAccountId(3)
                ->setEntityId(7)
                ->setType(ImageType::PRODUCT_IMAGE->name)
                ->setDisk('public')
                ->setPath('product_image/cap.jpg')
                ->setFilename('cap.jpg')
                ->setSize(1000)
                ->setMimeType('image/jpeg'),
        ])));
        $this->imageRepository->shouldReceive('create')
            ->once()
            ->withArgs(fn(array $image) => $image['entity_id'] === 70
                && $image['entity_type'] === ProductDomainObject::class
                && $image['account_id'] === 3
                && $image['type'] === ImageType::PRODUCT_IMAGE->name
                && $image['path'] === 'product_image/cap.jpg');

        $copy = $this->reuse([new ReusedPriceDTO(id: 71, price: 30.0, quantity: 5)], expectedTaxes: [1]);

        $this->assertSame('Casquette', $copy->getTitle());
    }

    public function testNoQuantityMeansNoLimit(): void
    {
        $this->reusable($this->cap());

        $copy = $this->reuse([new ReusedPriceDTO(id: 71, price: 30.0, quantity: null)], expectedTaxes: [1]);

        $this->assertNull($copy->getProductPrices()->sole()->getInitialQuantityAvailable());
    }

    public function testEverySizeTakesTheFirstPriceAndItsOwnQuantity(): void
    {
        $this->reusable($this->cap()
            ->setType(ProductPriceType::SIZED->name)
            ->setProductPrices(collect([$this->price(71, 'S'), $this->price(72, 'M')])));

        $copy = $this->reuse([
            new ReusedPriceDTO(id: 72, price: 1.0, quantity: 6),
            new ReusedPriceDTO(id: 71, price: 35.0, quantity: 5),
        ], expectedTaxes: [1]);

        $this->assertSame(
            [['S', 35.0, 5], ['M', 35.0, 6]],
            $copy->getProductPrices()->map(fn(ProductPriceDomainObject $price) => [
                $price->getLabel(), $price->getPrice(), $price->getInitialQuantityAvailable(),
            ])->all(),
        );
    }

    public function testAMissingOptionIsRefused(): void
    {
        $this->reusable($this->cap()->setProductPrices(collect([$this->price(71, 'S'), $this->price(72, 'M')])));
        $this->createProductService->shouldNotReceive('createProduct');

        $this->expectException(ProductReuseException::class);

        $this->service->reuseProducts($this->event(), collect([
            new ReusedProductDTO(product_id: 7, prices: [new ReusedPriceDTO(id: 71, price: 30.0, quantity: 5)]),
        ]));
    }

    public function testAProductOutsideThePastProductsIsRefused(): void
    {
        $this->reusable($this->cap());
        $this->createProductService->shouldNotReceive('createProduct');

        $this->expectException(ProductReuseException::class);

        $this->service->reuseProducts($this->event(), collect([
            new ReusedProductDTO(product_id: 999, prices: [new ReusedPriceDTO(id: 71, price: 30.0, quantity: 5)]),
        ]));
    }

    public function testADonationNeedsACharityNumber(): void
    {
        $this->reusable($this->cap()->setType(ProductPriceType::DONATION->name));
        $this->createProductService->shouldNotReceive('createProduct');

        $this->expectException(ProductReuseException::class);

        $this->service->reuseProducts($this->event(), collect([
            new ReusedProductDTO(product_id: 7, prices: [new ReusedPriceDTO(id: 71, price: 30.0, quantity: 5)]),
        ]));
    }

    /**
     * @dataProvider amountsProvider
     */
    public function testAmountsLargerThanTheNewPriceAreLeftOut(float $price, ?float $charity, ?float $deposit): void
    {
        $this->reusable($this->cap()->setCharityAmount(10.0)->setDepositAmount(15.0), charityNumber: '123');

        $copy = $this->reuse([new ReusedPriceDTO(id: 71, price: $price, quantity: 5)], expectedTaxes: [1]);

        $this->assertSame($charity, $copy->getCharityAmount());
        $this->assertSame($deposit, $copy->getDepositAmount());
    }

    public static function amountsProvider(): array
    {
        return [
            'same price' => [30.0, 10.0, 15.0],
            'under the deposit' => [12.0, 10.0, null],
            'under both' => [5.0, null, null],
        ];
    }

    private function reuse(array $prices, array $expectedTaxes): ProductDomainObject
    {
        $this->createProductService->shouldReceive('createProduct')
            ->once()
            ->withArgs(fn(ProductDomainObject $product, int $accountId, array $taxes) => $accountId === 3 && $taxes === $expectedTaxes)
            ->andReturnUsing(fn(ProductDomainObject $product) => $product->setId(70));

        return $this->service
            ->reuseProducts($this->event(), collect([new ReusedProductDTO(product_id: 7, prices: $prices)]))
            ->sole();
    }

    private function reusable(ProductDomainObject $product, ?string $charityNumber = null): void
    {
        $this->fetchService->shouldReceive('getReusableProducts')->andReturn(collect([
            new ReusableProductDTO(product: $product, event: (new EventDomainObject())->setId(10)),
        ]));
        $this->organizerSettingsRepository->shouldReceive('findFirstWhere')->with(['organizer_id' => 4])->andReturn(
            (new OrganizerSettingDomainObject())->setCharityRegistrationNumber($charityNumber),
        );
    }

    private function event(): EventDomainObject
    {
        return (new EventDomainObject())->setId(20)->setOrganizerId(4)->setAccountId(3);
    }

    private function cap(): ProductDomainObject
    {
        return (new ProductDomainObject())
            ->setId(7)
            ->setEventId(10)
            ->setTitle('Casquette')
            ->setDescription('<p>Brodée</p>')
            ->setType(ProductPriceType::PAID->name)
            ->setProductType(ProductType::GENERAL->name)
            ->setIsHidden(true)
            ->setSaleStartDate('2026-01-01 00:00:00')
            ->setSaleEndDate('2026-02-01 00:00:00')
            ->setTaxAndFees(collect([
                (new TaxAndFeesDomainObject())->setId(1)->setIsActive(true),
                (new TaxAndFeesDomainObject())->setId(2)->setIsActive(false),
            ]))
            ->setProductPrices(collect([$this->price(71)]));
    }

    private function price(int $id, ?string $label = null): ProductPriceDomainObject
    {
        return (new ProductPriceDomainObject())
            ->setId($id)
            ->setLabel($label)
            ->setPrice(30.0)
            ->setSaleEndDate('2026-02-01 00:00:00')
            ->setBibNumberStart(100)
            ->setInitialQuantityAvailable(50)
            ->setQuantitySold(42);
    }
}
