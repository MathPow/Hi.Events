<?php

namespace HiEvents\Services\Application\Handlers\Organizer\PageImport\DTO;

use HiEvents\DataTransferObjects\BaseDataObject;

class ImportOrganizerPageDTO extends BaseDataObject
{
    public function __construct(
        public readonly int    $accountId,
        public readonly ?int   $userId,
        /** @var list<string> one to three addresses */
        public readonly array  $urls,
        /** false: images and color only, no assistant turn (« Style » in « Ma page »). */
        public readonly bool   $withTexts = true,
    )
    {
    }
}
