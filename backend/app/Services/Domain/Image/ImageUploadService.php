<?php

namespace HiEvents\Services\Domain\Image;

use HiEvents\DomainObjects\ImageDomainObject;
use HiEvents\Repository\Interfaces\ImageRepositoryInterface;
use HiEvents\Services\Infrastructure\Image\Exception\CouldNotUploadImageException;
use HiEvents\Services\Infrastructure\Image\ImageMetadataService;
use HiEvents\Services\Infrastructure\Image\ImageOptimizationService;
use HiEvents\Services\Infrastructure\Image\ImageStorageService;
use HiEvents\Services\Infrastructure\Image\DTO\TranscodedVideoDTO;
use Illuminate\Http\UploadedFile;

class ImageUploadService
{
    public function __construct(
        private readonly ImageStorageService      $imageStorageService,
        private readonly ImageRepositoryInterface $imageRepository,
        private readonly ImageMetadataService     $imageMetadataService,
        private readonly ImageOptimizationService $imageOptimizationService,
    ) {
    }

    /**
     * A cover sent as a video: the web video, and its first frame as the cover image that
     * cards, link previews and emails show.
     *
     * @return ImageDomainObject The cover image.
     * @throws CouldNotUploadImageException
     */
    public function uploadVideoCover(
        TranscodedVideoDTO $transcoded,
        int          $entityId,
        string       $entityType,
        string       $coverType,
        string       $videoType,
        int          $accountId,
    ): ImageDomainObject
    {
        try {
            $storedVideo = $this->imageStorageService->store($transcoded->video, $videoType);
            $cover = $this->upload($transcoded->poster, $entityId, $entityType, $coverType, $accountId);
        } finally {
            @unlink($transcoded->video->getRealPath());
            @unlink($transcoded->poster->getRealPath());
        }

        $this->imageRepository->create([
            'account_id' => $accountId,
            'entity_id' => $entityId,
            'entity_type' => $entityType,
            'type' => $videoType,
            'filename' => $storedVideo->filename,
            'disk' => $storedVideo->disk,
            'path' => $storedVideo->path,
            'size' => $storedVideo->size,
            'mime_type' => 'video/mp4',
            'width' => $cover->getWidth(),
            'height' => $cover->getHeight(),
            'avg_colour' => $cover->getAvgColour(),
            'lqip_base64' => $cover->getLqipBase64(),
        ]);

        return $cover;
    }

    /**
     * @throws CouldNotUploadImageException
     */
    public function upload(
        UploadedFile $image,
        int          $entityId,
        string       $entityType,
        string       $imageType,
        int          $accountId,
    ): ImageDomainObject
    {
        $optimizedImage = $this->imageOptimizationService->optimize($image);

        try {
            $storedImage = $this->imageStorageService->store($optimizedImage, $imageType);
            $metadata = $this->imageMetadataService->extractMetadata($optimizedImage);
        } finally {
            if ($optimizedImage !== $image) {
                @unlink($optimizedImage->getRealPath());
            }
        }

        $data = [
            'account_id' => $accountId,
            'entity_id' => $entityId,
            'entity_type' => $entityType,
            'type' => $imageType,
            'filename' => $storedImage->filename,
            'disk' => $storedImage->disk,
            'path' => $storedImage->path,
            'size' => $storedImage->size,
            'mime_type' => $storedImage->mime_type,
        ];

        if ($metadata !== null) {
            $data['width'] = $metadata->width;
            $data['height'] = $metadata->height;
            $data['avg_colour'] = $metadata->avg_colour;
            $data['lqip_base64'] = $metadata->lqip_base64;
        }

        return $this->imageRepository->create($data);
    }
}
