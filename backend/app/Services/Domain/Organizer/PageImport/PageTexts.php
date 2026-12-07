<?php

namespace HiEvents\Services\Domain\Organizer\PageImport;

use HiEvents\DataTransferObjects\BaseDataObject;

class PageTexts extends BaseDataObject
{
    public function __construct(
        public readonly ?string $name,
        public readonly ?string $descriptionHtml,
        /** @var list<array{question: string, answer: string}> */
        public readonly array   $faqs,
        /** @var array{venue: ?string, address: ?string, city: ?string, postal: ?string}|null */
        public readonly ?array  $location = null,
        /** The organizer's next event, or its latest one: see PageTextWriter::event(). */
        public readonly ?array  $event = null,
    )
    {
    }
}
