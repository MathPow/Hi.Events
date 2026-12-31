<?php

namespace HiEvents\Services\Application\Handlers\Event;

use HiEvents\DomainObjects\Enums\ImageType;
use HiEvents\DomainObjects\EventDomainObject;
use HiEvents\DomainObjects\ImageDomainObject;
use HiEvents\Exceptions\InvalidGalleryOrderException;
use HiEvents\Repository\Interfaces\ImageRepositoryInterface;
use HiEvents\Services\Application\Handlers\Event\DTO\ReorderEventGalleryDTO;
use Illuminate\Database\DatabaseManager;
use Throwable;

/**
 * L'ordre des photos d'un evenement, glissees dans « Page de l'evenement »: la liste
 * donne chacune de ses photos, une fois, dans le nouvel ordre.
 */
class ReorderEventGalleryHandler
{
    public function __construct(
        private readonly ImageRepositoryInterface $imageRepository,
        private readonly DatabaseManager          $databaseManager,
    )
    {
    }

    /**
     * @throws InvalidGalleryOrderException|Throwable
     */
    public function handle(ReorderEventGalleryDTO $dto): void
    {
        $galleryIds = $this->imageRepository->findWhere([
            ImageDomainObject::ENTITY_ID => $dto->eventId,
            ImageDomainObject::ENTITY_TYPE => EventDomainObject::class,
            ImageDomainObject::TYPE => ImageType::EVENT_GALLERY->name,
        ])->map(fn(ImageDomainObject $image) => $image->getId())->sort()->values()->all();

        $orderedIds = array_map('intval', $dto->imageIds);
        $sortedIds = $orderedIds;
        sort($sortedIds);

        if ($sortedIds !== $galleryIds) {
            throw new InvalidGalleryOrderException(__('The photos have changed since this page was opened. Reload it and try again.'));
        }

        $this->databaseManager->transaction(function () use ($orderedIds) {
            foreach ($orderedIds as $position => $imageId) {
                $this->imageRepository->updateWhere(
                    attributes: [ImageDomainObject::POSITION => $position],
                    where: [ImageDomainObject::ID => $imageId],
                );
            }
        });
    }
}
