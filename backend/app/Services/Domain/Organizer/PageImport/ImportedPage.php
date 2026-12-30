<?php

namespace HiEvents\Services\Domain\Organizer\PageImport;

use HiEvents\DataTransferObjects\BaseDataObject;

/** One of the addresses an organizer pasted, once read. */
class ImportedPage extends BaseDataObject
{
    public function __construct(
        public readonly WebsiteSnapshot $snapshot,
        /** 'website', 'instagram' or 'platform' */
        public readonly string          $source,
        /** The ticketing service or network hosting the page. */
        public readonly ?string         $platform,
        /** The account the pasted address points to: [network, handle]. */
        public readonly ?array          $social,
        /** Instagram asked to sign in instead of showing the account: only its handle is known. */
        public readonly bool            $refused = false,
    )
    {
    }

    public function isWebsite(): bool
    {
        return $this->source === 'website';
    }
}
