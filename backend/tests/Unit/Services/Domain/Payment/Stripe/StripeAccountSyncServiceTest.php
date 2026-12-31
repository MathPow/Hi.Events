<?php

namespace Tests\Unit\Services\Domain\Payment\Stripe;

use HiEvents\DomainObjects\AccountDomainObject;
use HiEvents\DomainObjects\AccountStripePlatformDomainObject;
use HiEvents\Jobs\Payment\RegisterStripePaymentMethodDomainJob;
use HiEvents\Repository\Interfaces\AccountRepositoryInterface;
use HiEvents\Repository\Interfaces\AccountStripePlatformRepositoryInterface;
use HiEvents\Repository\Interfaces\AccountVatSettingRepositoryInterface;
use HiEvents\Services\Domain\Payment\Stripe\StripeAccountSyncService;
use Illuminate\Config\Repository;
use Illuminate\Contracts\Bus\Dispatcher;
use Mockery as m;
use Psr\Log\LoggerInterface;
use Stripe\Account;
use Tests\TestCase;

class StripeAccountSyncServiceTest extends TestCase
{
    private StripeAccountSyncService $service;
    private LoggerInterface $logger;
    private AccountRepositoryInterface $accountRepository;
    private AccountStripePlatformRepositoryInterface $accountStripePlatformRepository;
    private AccountVatSettingRepositoryInterface $vatSettingRepository;
    private Repository $config;
    private Dispatcher $dispatcher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->logger = m::mock(LoggerInterface::class);
        $this->accountRepository = m::mock(AccountRepositoryInterface::class);
        $this->accountStripePlatformRepository = m::mock(AccountStripePlatformRepositoryInterface::class);
        $this->vatSettingRepository = m::mock(AccountVatSettingRepositoryInterface::class);
        $this->config = m::mock(Repository::class);
        $this->dispatcher = m::mock(Dispatcher::class);

        $this->service = new StripeAccountSyncService(
            $this->logger,
            $this->accountRepository,
            $this->accountStripePlatformRepository,
            $this->vatSettingRepository,
            $this->config,
            $this->dispatcher,
        );
    }

    public function testIsStripeAccountCompleteReturnsTrueWhenBothEnabled(): void
    {
        $stripeAccount = new Account();
        $stripeAccount->charges_enabled = true;
        $stripeAccount->payouts_enabled = true;

        $result = $this->service->isStripeAccountComplete($stripeAccount);

        $this->assertTrue($result);
    }

    public function testIsStripeAccountCompleteReturnsFalseWhenChargesDisabled(): void
    {
        $stripeAccount = new Account();
        $stripeAccount->charges_enabled = false;
        $stripeAccount->payouts_enabled = true;

        $result = $this->service->isStripeAccountComplete($stripeAccount);

        $this->assertFalse($result);
    }

    public function testIsStripeAccountCompleteReturnsFalseWhenPayoutsDisabled(): void
    {
        $stripeAccount = new Account();
        $stripeAccount->charges_enabled = true;
        $stripeAccount->payouts_enabled = false;

        $result = $this->service->isStripeAccountComplete($stripeAccount);

        $this->assertFalse($result);
    }

    public function testIsStripeAccountCompleteReturnsFalseWhenBothDisabled(): void
    {
        $stripeAccount = new Account();
        $stripeAccount->charges_enabled = false;
        $stripeAccount->payouts_enabled = false;

        $result = $this->service->isStripeAccountComplete($stripeAccount);

        $this->assertFalse($result);
    }

    public function testMarkAccountAsCompleteRegistersThePaymentMethodDomain(): void
    {
        $stripeAccount = new Account('acct_123');
        $stripeAccount->charges_enabled = true;
        $stripeAccount->payouts_enabled = true;
        $stripeAccount->country = 'CA';

        $accountStripePlatform = (new AccountStripePlatformDomainObject())
            ->setId(7)
            ->setAccountId(3)
            ->setStripeAccountId('acct_123')
            ->setStripeConnectPlatform('ca')
            ->setStripeAccountDetails(['country' => 'CA']);

        $account = m::mock(AccountDomainObject::class);
        $account->shouldReceive('getCountry')->andReturn('CA');
        $account->shouldReceive('getIsManuallyVerified')->andReturn(true);

        $this->logger->shouldReceive('info');
        $this->accountStripePlatformRepository->shouldReceive('updateWhere')->once();
        $this->accountRepository->shouldReceive('findById')->with(3)->andReturn($account);
        $this->config->shouldReceive('get')->with('app.tax.eu_vat_handling_enabled')->andReturn(false);

        $this->dispatcher->shouldReceive('dispatch')
            ->once()
            ->with(m::on(fn($job) => $job instanceof RegisterStripePaymentMethodDomainJob
                && $job->stripeAccountId === 'acct_123'
                && $job->stripePlatform === 'ca'));

        $this->service->markAccountAsComplete($accountStripePlatform, $stripeAccount);

        $this->assertTrue(true);
    }

    protected function tearDown(): void
    {
        m::close();
        parent::tearDown();
    }
}
