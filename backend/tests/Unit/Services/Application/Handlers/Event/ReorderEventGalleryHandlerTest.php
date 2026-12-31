<?php

namespace Tests\Unit\Services\Application\Handlers\Event;

use HiEvents\DomainObjects\ImageDomainObject;
use HiEvents\Exceptions\InvalidGalleryOrderException;
use HiEvents\Repository\Interfaces\ImageRepositoryInterface;
use HiEvents\Services\Application\Handlers\Event\DTO\ReorderEventGalleryDTO;
use HiEvents\Services\Application\Handlers\Event\ReorderEventGalleryHandler;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Collection;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;

class ReorderEventGalleryHandlerTest extends TestCase
{
    private MockInterface|ImageRepositoryInterface $imageRepository;
    private ReorderEventGalleryHandler $handler;

    protected function setUp(): void
    {
        parent::setUp();

        $this->imageRepository = Mockery::mock(ImageRepositoryInterface::class);
        $databaseManager = Mockery::mock(DatabaseManager::class);
        $databaseManager->shouldReceive('transaction')->andReturnUsing(fn(callable $callback) => $callback());

        $this->handler = new ReorderEventGalleryHandler($this->imageRepository, $databaseManager);
    }

    public function testEachPhotoGetsItsPlaceInTheNewOrder(): void
    {
        $this->givenGallery([10, 11, 12]);

        foreach ([12 => 0, 10 => 1, 11 => 2] as $imageId => $position) {
            $this->imageRepository->shouldReceive('updateWhere')
                ->once()
                ->with(['position' => $position], ['id' => $imageId])
                ->andReturn(1);
        }

        $this->handler->handle(new ReorderEventGalleryDTO(eventId: 5, imageIds: [12, 10, 11]));
    }

    public function testAnOrderMissingAPhotoIsRefused(): void
    {
        $this->givenGallery([10, 11, 12]);
        $this->imageRepository->shouldNotReceive('updateWhere');

        $this->expectException(InvalidGalleryOrderException::class);

        $this->handler->handle(new ReorderEventGalleryDTO(eventId: 5, imageIds: [12, 10]));
    }

    public function testAPhotoOfAnotherEventIsRefused(): void
    {
        $this->givenGallery([10, 11]);
        $this->imageRepository->shouldNotReceive('updateWhere');

        $this->expectException(InvalidGalleryOrderException::class);

        $this->handler->handle(new ReorderEventGalleryDTO(eventId: 5, imageIds: [11, 99]));
    }

    private function givenGallery(array $ids): void
    {
        $this->imageRepository->shouldReceive('findWhere')
            ->once()
            ->andReturn(new Collection(array_map(fn(int $id) => (new ImageDomainObject())->setId($id), $ids)));
    }
}
