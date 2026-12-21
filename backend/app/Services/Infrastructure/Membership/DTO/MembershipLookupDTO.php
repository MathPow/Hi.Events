<?php

namespace HiEvents\Services\Infrastructure\Membership\DTO;

use HiEvents\DataTransferObjects\BaseDataObject;

class MembershipLookupDTO extends BaseDataObject
{
    public function __construct(
        public readonly ?string $firstName,
        public readonly ?string $lastName,
        public readonly ?string $email,
        public readonly ?string $dateOfBirth,
        public readonly ?string $memberNumber = null,
    )
    {
    }
}
