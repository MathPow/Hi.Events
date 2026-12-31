<?php

namespace Tests\Unit\Console\Commands;

use HiEvents\DomainObjects\AccountStripePlatformDomainObject;
use HiEvents\DomainObjects\Enums\PaymentMethodDomainRegistrationStatus;
use HiEvents\DomainObjects\Enums\StripePlatform;
use HiEvents\DomainObjects\OrganizerStripePlatformDomainObject;
use HiEvents\Repository\Interfaces\AccountStripePlatformRepositoryInterface;
use HiEvents\Repository\Interfaces\OrganizerStripePlatformRepositoryInterface;
use HiEvents\Services\Domain\Payment\Stripe\StripePaymentMethodDomainService;
use Illuminate\Support\Collection;
use Mockery as m;
use Mockery\MockInterface;
use Tests\TestCase;

class RegisterStripePaymentMethodDomainsCommandTest extends TestCase
{
    private StripePaymentMethodDomainService|MockInterface $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = m::mock(StripePaymentMethodDomainService::class);
        $this->service->shouldReceive('getDomain')->andReturn('billets.dehorsqc.com')->byDefault();

        $accountRepository = m::mock(AccountStripePlatformRepositoryInterface::class);
        $accountRepository->shouldReceive('findWhere')
            ->with([['stripe_account_id', 'not null', null]])
            ->andReturn(new Collection([
                $this->accountRow(1, 'acct_complete', '2026-01-01 00:00:00', null, 'ca'),
                $this->accountRow(2, 'acct_charges', null, ['charges_enabled' => true], 'ca'),
                $this->accountRow(3, 'acct_charges_json', null, '{"charges_enabled":true}', null),
                $this->accountRow(4, 'acct_pending', null, ['charges_enabled' => false], 'ca'),
                $this->accountRow(5, 'acct_shared', '2026-01-01 00:00:00', null, 'ca'),
            ]));

        $organizerRepository = m::mock(OrganizerStripePlatformRepositoryInterface::class);
        $organizerRepository->shouldReceive('findWhere')
            ->with([['stripe_account_id', 'not null', null]])
            ->andReturn(new Collection([
                $this->organizerRow(10, 'acct_organizer', '2026-02-01 00:00:00', 'ca'),
                $this->organizerRow(11, 'acct_organizer_pending', null, 'ca'),
                $this->organizerRow(12, 'acct_shared', '2026-02-01 00:00:00', 'ca'),
            ]));

        $this->instance(StripePaymentMethodDomainService::class, $this->service);
        $this->instance(AccountStripePlatformRepositoryInterface::class, $accountRepository);
        $this->instance(OrganizerStripePlatformRepositoryInterface::class, $organizerRepository);
    }

    public function testRegistersOnThePlatformsAndEveryAccountThatCanCharge(): void
    {
        $registered = [];
        $this->service->shouldReceive('register')
            ->times(7)
            ->andReturnUsing(function (?string $accountId, ?StripePlatform $platform) use (&$registered) {
                $registered[] = ($accountId ?? 'platform') . ':' . ($platform?->value ?? 'default');

                return PaymentMethodDomainRegistrationStatus::CREATED;
            });

        $this->artisan('stripe:register-payment-method-domains')
            ->expectsOutputToContain('billets.dehorsqc.com')
            ->assertSuccessful()
            ->run();

        $this->assertEqualsCanonicalizing([
            'platform:default',
            'platform:ca',
            'acct_complete:ca',
            'acct_charges:ca',
            'acct_charges_json:default',
            'acct_organizer:ca',
            'acct_shared:ca',
        ], $registered);
    }

    public function testDryRunDoesNotCallStripe(): void
    {
        $this->service->shouldNotReceive('register');

        $this->artisan('stripe:register-payment-method-domains', ['--dry-run' => true])
            ->expectsOutput('Would register billets.dehorsqc.com on platform (default)')
            ->expectsOutput('Would register billets.dehorsqc.com on acct_organizer (organizer 10)')
            ->doesntExpectOutputToContain('acct_pending')
            ->assertSuccessful();
    }

    public function testFailsWhenARegistrationFails(): void
    {
        $this->service->shouldReceive('register')
            ->andReturn(PaymentMethodDomainRegistrationStatus::FAILED);

        $this->artisan('stripe:register-payment-method-domains')->assertFailed();
    }

    public function testFailsWithoutAPublicDomain(): void
    {
        $this->service->shouldReceive('getDomain')->andReturn(null);
        $this->service->shouldNotReceive('register');

        $this->artisan('stripe:register-payment-method-domains')->assertFailed();
    }

    private function accountRow(int $accountId, string $stripeAccountId, ?string $completedAt, array|string|null $details, ?string $platform): AccountStripePlatformDomainObject
    {
        return (new AccountStripePlatformDomainObject())
            ->setId($accountId)
            ->setAccountId($accountId)
            ->setStripeAccountId($stripeAccountId)
            ->setStripeSetupCompletedAt($completedAt)
            ->setStripeAccountDetails($details)
            ->setStripeConnectPlatform($platform);
    }

    private function organizerRow(int $organizerId, string $stripeAccountId, ?string $completedAt, ?string $platform): OrganizerStripePlatformDomainObject
    {
        return (new OrganizerStripePlatformDomainObject())
            ->setId($organizerId)
            ->setOrganizerId($organizerId)
            ->setStripeAccountId($stripeAccountId)
            ->setStripeSetupCompletedAt($completedAt)
            ->setStripeAccountDetails(null)
            ->setStripeConnectPlatform($platform);
    }

    protected function tearDown(): void
    {
        m::close();
        parent::tearDown();
    }
}
