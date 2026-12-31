<?php

namespace HiEvents\DomainObjects\Enums;

use HiEvents\DomainObjects\EventDomainObject;
use HiEvents\DomainObjects\OrganizerDomainObject;
use HiEvents\DomainObjects\ProductDomainObject;
use HiEvents\DomainObjects\UserDomainObject;
use InvalidArgumentException;

enum ImageType
{
    use BaseEnum;

    case GENERIC;

    // Event images
    case EVENT_COVER;
    // The looping video of a cover sent as a video; the EVENT_COVER is then its first frame.
    case EVENT_COVER_VIDEO;
    case EVENT_GALLERY;
    case TICKET_LOGO;

    // Organizer images
    case ORGANIZER_LOGO;
    case ORGANIZER_COVER;

    // Product images
    case PRODUCT_IMAGE;

    public static function eventImageTypes(): array
    {
        return [
            self::EVENT_COVER,
            self::EVENT_COVER_VIDEO,
            self::EVENT_GALLERY,
            self::TICKET_LOGO,
        ];
    }

    /**
     * The types an upload may name: a cover video is only made from an EVENT_COVER upload.
     */
    public static function uploadableValues(): array
    {
        return array_values(array_diff(self::valuesArray(), [self::EVENT_COVER_VIDEO->name]));
    }

    public static function organizerImageTypes(): array
    {
        return [
            self::ORGANIZER_LOGO,
            self::ORGANIZER_COVER,
        ];
    }

    public static function productImageTypes(): array
    {
        return [
            self::PRODUCT_IMAGE,
        ];
    }

    public static function genericImageTypes(): array
    {
        return [
            self::GENERIC,
        ];
    }

    public static function getMinimumDimensionsMap(ImageType $imageType): array
    {
        $map = [
            self::GENERIC->name => [50, 50],
            self::EVENT_COVER->name => [600, 50],
            self::EVENT_GALLERY->name => [300, 300],
            self::TICKET_LOGO->name => [100, 100],
            self::ORGANIZER_LOGO->name => [100, 100],
            self::ORGANIZER_COVER->name => [600, 50],
            self::PRODUCT_IMAGE->name => [100, 100],
        ];

        return $map[$imageType->name] ?? $map[self::GENERIC->name];
    }

    public function getEntityType(): string
    {
        if (in_array($this, self::eventImageTypes())) {
            return EventDomainObject::class;
        }

        if (in_array($this, self::organizerImageTypes())) {
            return OrganizerDomainObject::class;
        }

        if (in_array($this, self::productImageTypes())) {
            return ProductDomainObject::class;
        }

        if (in_array($this, self::genericImageTypes())) {
            return UserDomainObject::class;
        }

        throw new InvalidArgumentException('Invalid image type: ' . $this->name);
    }
}
