<?php

namespace HiEvents\Services\Application\Handlers\Organizer\PageImport\DTO;

use HiEvents\DataTransferObjects\BaseDataObject;

/** What « Ma page » could take from a website or a profile; the organizer chooses before publishing. */
class OrganizerPageSuggestionDTO extends BaseDataObject
{
    public function __construct(
        public readonly string  $source_url,
        /** 'website', 'instagram' or 'platform' */
        public readonly string  $source,
        /** The ticketing service or network hosting the page; what is its own was left out. */
        public readonly ?string $platform,
        public readonly ?string $name,
        public readonly ?string $description,
        public readonly ?string $accent,
        /** data: URL of the image, ready for the draft */
        public readonly ?string $logo,
        public readonly ?string $cover,
        /** @var list<array{platform: string, handle: string}> */
        public readonly array   $social_links,
        /** @var list<array{question: string, answer: string}> */
        public readonly array   $faqs,
        /** The texts were written by the assistant (false: taken as is from the page). */
        public readonly bool    $written_by_assistant,
        /** The page showed little (Instagram without an account, nearly empty site). */
        public readonly bool    $limited,
        /** The organizer's own website among the addresses, as https://host. */
        public readonly ?string $website_url = null,
        /** @var array{venue: ?string, address: ?string, city: ?string, postal: ?string}|null */
        public readonly ?array  $location = null,
        /**
         * The next event the pages announce, or the latest one moved to next year: a draft to check.
         * @var array{title: string, category: string, start: string, end: ?string, moved_to_next_year: bool,
         *     location: ?array, description: ?string,
         *     tickets: list<array{title: string, price: ?float, description: ?string}>,
         *     options: list<array{title: string, price: ?float, description: ?string}>}|null
         */
        public readonly ?array  $event = null,
        /** @var list<array{url: string, reason: string}> addresses that could not be read */
        public readonly array   $skipped = [],
        /** Instagram did not show the account: its handle is kept, the organizer adds the rest. */
        public readonly bool    $instagram_refused = false,
    )
    {
    }
}
