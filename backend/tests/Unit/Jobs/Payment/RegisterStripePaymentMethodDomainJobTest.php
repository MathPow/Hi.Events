<?php

namespace Tests\Unit\Jobs\Payment;

use HiEvents\DomainObjects\Enums\PaymentMethodDomainRegistrationStatus;
use HiEvents\DomainObjects\Enums\StripePlatform;
use HiEvents\Jobs\Payment\RegisterStripePaymentMethodDomainJob;
use HiEvents\Services\Domain\Payment\Stripe\StripePaymentMethodDomainService;
use Mockery as m;
use Tests\TestCase;

class RegisterStripePaymentMethodDomainJobTest extends TestCase
{
    public function testRegistersOnThePlatformAndTheConnectedAccount(): void
    {
        $service = m::mock(StripePaymentMethodDomainService::class);
        $service->shouldReceive('register')->once()->ordered()
            ->with(null, StripePlatform::CANADA)
            ->andReturn(PaymentMethodDomainRegistrationStatus::ALREADY_ACTIVE);
        $service->shouldReceive('register')->once()->ordered()
            ->with('acct_1', StripePlatform::CANADA)
            ->andReturn(PaymentMethodDomainRegistrationStatus::CREATED);

        (new RegisterStripePaymentMethodDomainJob('acct_1', 'ca'))->handle($service);

        $this->assertTrue(true);
    }

    protected function tearDown(): void
    {
        m::close();
        parent::tearDown();
    }
}
