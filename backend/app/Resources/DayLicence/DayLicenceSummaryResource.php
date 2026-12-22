<?php

namespace HiEvents\Resources\DayLicence;

use HiEvents\Services\Domain\DayLicence\DTO\DayLicenceSummaryDTO;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin DayLicenceSummaryDTO
 */
class DayLicenceSummaryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'paid_count' => $this->paid_count,
            'under_free_age_count' => $this->under_free_age_count,
            'free_registration_count' => $this->free_registration_count,
            'member_count' => $this->member_count,
            'without_licence_count' => $this->without_licence_count,
            'total_collected' => $this->total_collected,
            'total_owed' => $this->total_owed,
            'currency' => $this->currency,
        ];
    }
}
