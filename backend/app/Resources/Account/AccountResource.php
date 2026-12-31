<?php

namespace HiEvents\Resources\Account;

use HiEvents\DomainObjects\AccountDomainObject;
use HiEvents\Services\Domain\Account\AccountFeatureService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AccountDomainObject
 */
class AccountResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $activeStripePlatform = $this->getPrimaryStripePlatform();
        $isHiEvents = config('app.is_hi_events', false);

        return [
            'id' => $this->getId(),
            'name' => $this->getName(),
            'currency_code' => $this->getCurrencyCode(),
            'timezone' => $this->getTimezone(),
            'event_types' => $this->getEventTypes(),
            'updated_at' => $this->getUpdatedAt(),

            'is_account_email_confirmed' => $this->getAccountVerifiedAt() !== null,
            'is_saas_mode_enabled' => config('app.saas_mode_enabled'),

            $this->mergeWhen(config('app.saas_mode_enabled') && $activeStripePlatform, fn() => [
                'stripe_account_id' => $activeStripePlatform->getStripeAccountId(),
                'stripe_connect_setup_complete' => $activeStripePlatform->getStripeSetupCompletedAt() !== null,
                'stripe_account_details' => $activeStripePlatform->getStripeAccountDetails(),
                'stripe_platform' => $this->getActiveStripePlatform()?->value,
            ]),
            $this->mergeWhen($isHiEvents,  fn() => [
                'stripe_hi_events_primary_platform' => config('services.stripe.primary_platform')
            ]),

            $this->mergeWhen($this->getConfiguration() !== null, fn() => [
                'configuration' => new AccountConfigurationResource($this->getConfiguration()),
            ]),
            'requires_manual_verification' => config('app.saas_mode_enabled') && !$this->getIsManuallyVerified(),
            'platform_payments_allowed' => $this->getPlatformPaymentsAllowed(),
            'donation_receipts_allowed' => $this->getDonationReceiptsAllowed(),
            'day_licence_allowed' => $this->getDayLicenceAllowed(),
            // Les fonctionnalites en essai ouvertes au compte (Parcours, Suivi en direct...).
            'features' => app(AccountFeatureService::class)->enabledFeatures($this->resource),
            // What Stripe takes on each card payment, for the fee examples of Settings → Payments.
            'stripe_processing_fees' => [
                'percentage' => (float)config('services.stripe.processing_fee_percentage', 0),
                'fixed' => (float)config('services.stripe.processing_fee_fixed', 0),
            ],
        ];
    }
}
