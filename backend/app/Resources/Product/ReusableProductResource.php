<?php

namespace HiEvents\Resources\Product;

use HiEvents\Services\Domain\Product\DTO\ReusableProductDTO;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ReusableProductDTO
 */
class ReusableProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'product' => new ProductResource($this->product),
            'event' => [
                'id' => $this->event->getId(),
                'title' => $this->event->getTitle(),
                'start_date' => $this->event->getStartDate(),
                'timezone' => $this->event->getTimezone(),
                'currency' => $this->event->getCurrency(),
            ],
        ];
    }
}
