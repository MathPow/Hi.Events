<?php

namespace HiEvents\Resources\Attendee;

use HiEvents\DomainObjects\AttendeeDomainObject;
use HiEvents\DomainObjects\Status\AttendeeStatus;
use HiEvents\Resources\Product\ProductMinimalResourcePublic;
use HiEvents\Services\Infrastructure\Wallet\WalletConfig;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AttendeeDomainObject
 */
class AttendeeResourcePublic extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->getId(),
            'email' => $this->getEmail(),
            'status' => $this->getStatus(),
            'first_name' => $this->getFirstName(),
            'last_name' => $this->getLastName(),
            'public_id' => $this->getPublicId(),
            'short_id' => $this->getShortId(),
            'bib_number' => $this->getBibNumber(),
            'product_id' => $this->getProductId(),
            'product_price_id' => $this->getProductPriceId(),
            'product' => $this->when((bool)$this->getProduct(), fn() => new ProductMinimalResourcePublic($this->getProduct())),
            'locale' => $this->getLocale(),
            'apple_wallet_pass' => $this->getStatus() === AttendeeStatus::ACTIVE->name
                && app(WalletConfig::class)->isAppleEnabled(),
            // Le premier passage a l'entree, quand les check-ins sont charges (Mes billets).
            'checked_in_at' => $this->when(
                condition: $this->getCheckIns() !== null,
                value: fn() => $this->getCheckIns()->min(fn($checkIn) => $checkIn->getCreatedAt()),
            ),
        ];
    }
}
