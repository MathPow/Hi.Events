<?php

namespace Tests\Unit\Services\Domain\Payment\Stripe;

use HiEvents\DomainObjects\Enums\PaymentMethodDomainRegistrationStatus;
use HiEvents\DomainObjects\Enums\StripePlatform;
use HiEvents\Exceptions\Stripe\StripeClientConfigurationException;
use HiEvents\Services\Domain\Payment\Stripe\StripePaymentMethodDomainService;
use HiEvents\Services\Infrastructure\Stripe\StripeClientFactory;
use Illuminate\Config\Repository;
use Mockery as m;
use Mockery\MockInterface;
use Psr\Log\LoggerInterface;
use Stripe\Collection;
use Stripe\Exception\InvalidRequestException;
use Stripe\PaymentMethodDomain;
use Stripe\StripeClient;
use Tests\TestCase;

class StripePaymentMethodDomainServiceTest extends TestCase
{
    private StripeClientFactory|MockInterface $clientFactory;
    private Repository|MockInterface $config;
    private LoggerInterface|MockInterface $logger;
    private MockInterface $paymentMethodDomains;
    private StripePaymentMethodDomainService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->clientFactory = m::mock(StripeClientFactory::class);
        $this->config = m::mock(Repository::class);
        $this->logger = m::mock(LoggerInterface::class);
        $this->logger->shouldReceive('info')->byDefault();

        $this->paymentMethodDomains = m::mock();
        $stripeClient = m::mock(StripeClient::class);
        $stripeClient->paymentMethodDomains = $this->paymentMethodDomains;
        $this->clientFactory->shouldReceive('createForPlatform')->andReturn($stripeClient)->byDefault();

        $this->config->shouldReceive('get')->with('app.frontend_url')->andReturn('https://Billets.DehorsQC.com/')->byDefault();

        $this->service = new StripePaymentMethodDomainService($this->clientFactory, $this->config, $this->logger);
    }

    public function testDomainIsTheFrontendHost(): void
    {
        $this->assertSame('billets.dehorsqc.com', $this->service->getDomain());
    }

    public function testLocalFrontendHasNoDomain(): void
    {
        foreach (['http://localhost:5678', 'https://127.0.0.1', '', 'not a url'] as $url) {
            $config = m::mock(Repository::class);
            $config->shouldReceive('get')->with('app.frontend_url')->andReturn($url);
            $service = new StripePaymentMethodDomainService($this->clientFactory, $config, $this->logger);

            $this->assertNull($service->getDomain(), $url);
        }
    }

    public function testSkipsWithoutCallingStripeWhenThereIsNoDomain(): void
    {
        $config = m::mock(Repository::class);
        $config->shouldReceive('get')->with('app.frontend_url')->andReturn('http://localhost');
        $this->clientFactory->shouldNotReceive('createForPlatform');

        $service = new StripePaymentMethodDomainService($this->clientFactory, $config, $this->logger);

        $this->assertSame(PaymentMethodDomainRegistrationStatus::SKIPPED, $service->register('acct_1'));
    }

    public function testCreatesTheDomainOnTheConnectedAccountWhenMissing(): void
    {
        $this->clientFactory->shouldReceive('createForPlatform')->once()->with(StripePlatform::CANADA)
            ->andReturn($this->clientWith($this->paymentMethodDomains));

        $this->paymentMethodDomains->shouldReceive('all')->once()
            ->with(['domain_name' => 'billets.dehorsqc.com', 'limit' => 1], ['stripe_account' => 'acct_1'])
            ->andReturn($this->list([]));
        $this->paymentMethodDomains->shouldReceive('create')->once()
            ->with(['domain_name' => 'billets.dehorsqc.com', 'enabled' => true], ['stripe_account' => 'acct_1'])
            ->andReturn($this->domain('pmd_1', true, 'active'));

        $this->assertSame(
            PaymentMethodDomainRegistrationStatus::CREATED,
            $this->service->register('acct_1', StripePlatform::CANADA),
        );
    }

    public function testPlatformRegistrationSendsNoStripeAccountHeader(): void
    {
        $this->paymentMethodDomains->shouldReceive('all')->once()
            ->with(['domain_name' => 'billets.dehorsqc.com', 'limit' => 1], null)
            ->andReturn($this->list([]));
        $this->paymentMethodDomains->shouldReceive('create')->once()
            ->with(['domain_name' => 'billets.dehorsqc.com', 'enabled' => true], null)
            ->andReturn($this->domain('pmd_1', true, 'active'));

        $this->assertSame(PaymentMethodDomainRegistrationStatus::CREATED, $this->service->register(null));
    }

    public function testDoesNothingWhenTheDomainIsAlreadyActive(): void
    {
        $this->paymentMethodDomains->shouldReceive('all')->once()
            ->andReturn($this->list([$this->domain('pmd_1', true, 'active')]));
        $this->paymentMethodDomains->shouldNotReceive('create');
        $this->paymentMethodDomains->shouldNotReceive('update');
        $this->paymentMethodDomains->shouldNotReceive('validate');

        $this->assertSame(PaymentMethodDomainRegistrationStatus::ALREADY_ACTIVE, $this->service->register('acct_1'));
    }

    public function testValidatesWhenApplePayIsNotActive(): void
    {
        $this->paymentMethodDomains->shouldReceive('all')->once()
            ->andReturn($this->list([$this->domain('pmd_1', true, 'inactive')]));
        $this->paymentMethodDomains->shouldNotReceive('create');
        $this->paymentMethodDomains->shouldReceive('validate')->once()
            ->with('pmd_1', null, ['stripe_account' => 'acct_1'])
            ->andReturn($this->domain('pmd_1', true, 'active'));

        $this->assertSame(PaymentMethodDomainRegistrationStatus::VALIDATED, $this->service->register('acct_1'));
    }

    public function testReEnablesADisabledDomain(): void
    {
        $this->paymentMethodDomains->shouldReceive('all')->once()
            ->andReturn($this->list([$this->domain('pmd_1', false, 'active')]));
        $this->paymentMethodDomains->shouldReceive('update')->once()
            ->with('pmd_1', ['enabled' => true], ['stripe_account' => 'acct_1'])
            ->andReturn($this->domain('pmd_1', true, 'active'));
        $this->paymentMethodDomains->shouldNotReceive('validate');

        $this->assertSame(PaymentMethodDomainRegistrationStatus::VALIDATED, $this->service->register('acct_1'));
    }

    public function testStripeErrorsAreLoggedAndSwallowed(): void
    {
        $this->paymentMethodDomains->shouldReceive('all')->once()
            ->andThrow(new InvalidRequestException('No such account'));
        $this->logger->shouldReceive('warning')->once();

        $this->assertSame(PaymentMethodDomainRegistrationStatus::FAILED, $this->service->register('acct_1'));
    }

    public function testMissingStripeKeyIsLoggedAndSwallowed(): void
    {
        $this->clientFactory->shouldReceive('createForPlatform')->once()
            ->andThrow(new StripeClientConfigurationException('Stripe secret key not configured'));
        $this->logger->shouldReceive('warning')->once();

        $this->assertSame(PaymentMethodDomainRegistrationStatus::FAILED, $this->service->register(null, StripePlatform::IRELAND));
    }

    private function clientWith(MockInterface $paymentMethodDomains): StripeClient
    {
        $stripeClient = m::mock(StripeClient::class);
        $stripeClient->paymentMethodDomains = $paymentMethodDomains;

        return $stripeClient;
    }

    private function list(array $domains): Collection
    {
        return Collection::constructFrom(['object' => 'list', 'data' => $domains]);
    }

    private function domain(string $id, bool $enabled, string $applePayStatus): PaymentMethodDomain
    {
        return PaymentMethodDomain::constructFrom([
            'id' => $id,
            'object' => 'payment_method_domain',
            'domain_name' => 'billets.dehorsqc.com',
            'enabled' => $enabled,
            'apple_pay' => ['status' => $applePayStatus],
        ]);
    }

    protected function tearDown(): void
    {
        m::close();
        parent::tearDown();
    }
}
