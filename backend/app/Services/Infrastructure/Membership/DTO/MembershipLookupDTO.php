<?php

namespace HiEvents\Services\Infrastructure\Membership\DTO;

use HiEvents\DataTransferObjects\BaseDataObject;

/**
 * The only fields the federation accepts for the check: never the membership number.
 */
class MembershipLookupDTO extends BaseDataObject
{
    public function __construct(
        public readonly ?string $firstName,
        public readonly ?string $lastName,
        public readonly ?string $dateOfBirth,
    )
    {
    }
}
