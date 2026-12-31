<?php

namespace Tests\Unit\Services\Domain\Account;

use HiEvents\DomainObjects\AccountDomainObject;
use HiEvents\DomainObjects\Enums\AccountFeature;
use HiEvents\DomainObjects\EventDomainObject;
use HiEvents\Exceptions\AccountFeatureNotEnabledException;
use HiEvents\Repository\Interfaces\AccountRepositoryInterface;
use HiEvents\Repository\Interfaces\EventRepositoryInterface;
use HiEvents\Services\Domain\Account\AccountFeatureService;
use Illuminate\Config\Repository;
use Mockery;
use Mockery\MockInterface;
use Tests\TestCase;

class AccountFeatureServiceTest extends TestCase
{
    private MockInterface|AccountRepositoryInterface $accountRepository;
    private MockInterface|EventRepositoryInterface $eventRepository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->accountRepository = Mockery::mock(AccountRepositoryInterface::class);
        $this->eventRepository = Mockery::mock(EventRepositoryInterface::class);
    }

    public function testAnAccountGetsOnlyTheFeaturesItWasGiven(): void
    {
        $service = $this->service(allForEveryone: false);
        $account = $this->account(['COURSES']);

        $this->assertTrue($service->isEnabled($account, AccountFeature::COURSES));
        $this->assertFalse($service->isEnabled($account, AccountFeature::LIVE_TRACKING));
        $this->assertSame(['COURSES'], $service->enabledFeatures($account));
    }

    public function testAnAccountWithoutFeaturesGetsNone(): void
    {
        $service = $this->service(allForEveryone: false);

        $this->assertSame([], $service->enabledFeatures($this->account(null)));
    }

    public function testUnknownFeaturesAndJsonStringsAreHandled(): void
    {
        $service = $this->service(allForEveryone: false);

        $this->assertSame(['LIVE_TRACKING'], $service->enabledFeatures($this->account('["LIVE_TRACKING","GONE"]')));
    }

    public function testEveryFeatureIsOpenWhenTheConfigurationSaysSo(): void
    {
        $service = $this->service(allForEveryone: true);

        $this->assertSame(AccountFeature::valuesArray(), $service->enabledFeatures($this->account(null)));
        $this->assertTrue($service->isEnabledForEvent(9, AccountFeature::LIVE_TRACKING));
    }

    public function testTheEventsAccountDecides(): void
    {
        $this->eventRepository->shouldReceive('findById')->with(9)->andReturn((new EventDomainObject())->setId(9)->setAccountId(4));
        $this->accountRepository->shouldReceive('findById')->with(4)->andReturn($this->account(['LIVE_TRACKING']));

        $service = $this->service(allForEveryone: false);

        $this->assertTrue($service->isEnabledForEvent(9, AccountFeature::LIVE_TRACKING));
        $this->assertFalse($service->isEnabledForEvent(9, AccountFeature::COURSES));
    }

    public function testAssertingAMissingFeatureThrows(): void
    {
        $this->accountRepository->shouldReceive('findById')->with(4)->andReturn($this->account([]));

        $this->expectException(AccountFeatureNotEnabledException::class);

        $this->service(allForEveryone: false)->assertEnabledForAccount(4, AccountFeature::COURSES);
    }

    private function service(bool $allForEveryone): AccountFeatureService
    {
        return new AccountFeatureService(
            $this->accountRepository,
            $this->eventRepository,
            new Repository(['features' => ['all' => $allForEveryone]]),
        );
    }

    private function account(array|string|null $features): AccountDomainObject
    {
        return (new AccountDomainObject())->setId(4)->setFeatures($features);
    }
}
