<?php

namespace HiEvents\Services\Domain\DayLicence\DTO;

use HiEvents\DataTransferObjects\BaseDataObject;

class DayLicenceSummaryDTO extends BaseDataObject
{
    public function __construct(
        public int    $paid_count,
        public int    $under_free_age_count,
        public int    $free_registration_count,
        public int    $member_count,
        public int    $without_licence_count,
        public float  $total_collected,
        public float  $total_owed,
        public string $currency,
    )
    {
    }
}
