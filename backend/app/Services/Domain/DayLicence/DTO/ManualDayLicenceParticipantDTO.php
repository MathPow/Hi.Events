<?php

namespace HiEvents\Services\Domain\DayLicence\DTO;

use HiEvents\DataTransferObjects\BaseDataObject;

class ManualDayLicenceParticipantDTO extends BaseDataObject
{
    public function __construct(
        public ?string $lastName,
        public ?string $email,
        public ?string $dateOfBirth,
        public ?string $city,
        public ?string $postalCode,
    )
    {
    }
}
