<?php

namespace HiEvents\Jobs\Payment;

use HiEvents\DomainObjects\Enums\StripePlatform;
use HiEvents\Services\Domain\Payment\Stripe\StripePaymentMethodDomainService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

class RegisterStripePaymentMethodDomainJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public function __construct(
        public readonly string  $stripeAccountId,
        public readonly ?string $stripePlatform = null,
    )
    {
    }

    public function handle(StripePaymentMethodDomainService $paymentMethodDomainService): void
    {
        $platform = StripePlatform::fromString($this->stripePlatform);

        $paymentMethodDomainService->register(null, $platform);
        $paymentMethodDomainService->register($this->stripeAccountId, $platform);
    }
}
