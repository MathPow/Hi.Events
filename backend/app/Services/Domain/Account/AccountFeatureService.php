<?php

declare(strict_types=1);

namespace HiEvents\Services\Domain\Account;

use HiEvents\DomainObjects\AccountDomainObject;
use HiEvents\DomainObjects\Enums\AccountFeature;
use HiEvents\Exceptions\AccountFeatureNotEnabledException;
use HiEvents\Repository\Interfaces\AccountRepositoryInterface;
use HiEvents\Repository\Interfaces\EventRepositoryInterface;
use Illuminate\Config\Repository;

/**
 * Les fonctionnalites en essai qu'un compte peut utiliser: celles qu'un superadmin
 * lui a ouvertes, ou toutes quand la configuration les ouvre a tous (dev).
 */
class AccountFeatureService
{
    public function __construct(
        private readonly AccountRepositoryInterface $accountRepository,
        private readonly EventRepositoryInterface   $eventRepository,
        private readonly Repository                 $config,
    )
    {
    }

    /** Les fonctionnalites qu'un superadmin a ouvertes au compte, sans celles qui n'existent plus. */
    public function grantedFeatures(AccountDomainObject $account): array
    {
        $features = $account->getFeatures();
        if (is_string($features)) {
            $features = json_decode($features, true);
        }

        return array_values(array_intersect(AccountFeature::valuesArray(), is_array($features) ? $features : []));
    }

    /** Ce que le compte peut utiliser. */
    public function enabledFeatures(AccountDomainObject $account): array
    {
        return $this->allEnabled() ? AccountFeature::valuesArray() : $this->grantedFeatures($account);
    }

    public function isEnabled(AccountDomainObject $account, AccountFeature $feature): bool
    {
        return in_array($feature->name, $this->enabledFeatures($account), true);
    }

    public function isEnabledForAccount(int $accountId, AccountFeature $feature): bool
    {
        return $this->allEnabled() || $this->isEnabled($this->accountRepository->findById($accountId), $feature);
    }

    public function isEnabledForEvent(int $eventId, AccountFeature $feature): bool
    {
        return $this->allEnabled()
            || $this->isEnabledForAccount($this->eventRepository->findById($eventId)->getAccountId(), $feature);
    }

    /**
     * @throws AccountFeatureNotEnabledException
     */
    public function assertEnabledForAccount(int $accountId, AccountFeature $feature): void
    {
        if (!$this->isEnabledForAccount($accountId, $feature)) {
            throw new AccountFeatureNotEnabledException(__('This feature is not available for your account yet.'));
        }
    }

    private function allEnabled(): bool
    {
        return (bool)$this->config->get('features.all');
    }
}
