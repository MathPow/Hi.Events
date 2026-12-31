<?php

namespace HiEvents\Console\Commands;

use HiEvents\DomainObjects\AccountStripePlatformDomainObject;
use HiEvents\DomainObjects\Enums\PaymentMethodDomainRegistrationStatus;
use HiEvents\DomainObjects\Enums\StripePlatform;
use HiEvents\DomainObjects\OrganizerStripePlatformDomainObject;
use HiEvents\Repository\Interfaces\AccountStripePlatformRepositoryInterface;
use HiEvents\Repository\Interfaces\OrganizerStripePlatformRepositoryInterface;
use HiEvents\Services\Domain\Payment\Stripe\StripePaymentMethodDomainService;
use Illuminate\Console\Command;

class RegisterStripePaymentMethodDomainsCommand extends Command
{
    protected $signature = 'stripe:register-payment-method-domains
                            {--dry-run : Show what would be registered without calling Stripe}';

    protected $description = 'Register the frontend domain as a Stripe payment method domain (Apple Pay, Google Pay) on the platform and every connected account';

    public function __construct(
        private readonly StripePaymentMethodDomainService           $paymentMethodDomainService,
        private readonly AccountStripePlatformRepositoryInterface   $accountStripePlatformRepository,
        private readonly OrganizerStripePlatformRepositoryInterface $organizerStripePlatformRepository,
    )
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $domain = $this->paymentMethodDomainService->getDomain();

        if ($domain === null) {
            $this->error(__('APP_FRONTEND_URL has no public domain to register.'));

            return self::FAILURE;
        }

        $dryRun = (bool)$this->option('dry-run');
        $targets = $this->collectTargets();

        $this->info(__('Domain: :domain (:count Stripe accounts)', ['domain' => $domain, 'count' => count($targets)]));

        if ($dryRun) {
            $this->warn(__('DRY RUN - Stripe will not be called'));
        }

        $failures = 0;

        foreach ($targets as $target) {
            $label = $target['account_id'] === null
                ? sprintf('platform (%s)', $target['platform']?->value ?? 'default')
                : sprintf('%s (%s)', $target['account_id'], $target['source']);

            if ($dryRun) {
                $this->line(__('Would register :domain on :target', ['domain' => $domain, 'target' => $label]));
                continue;
            }

            $status = $this->paymentMethodDomainService->register($target['account_id'], $target['platform']);

            if ($status === PaymentMethodDomainRegistrationStatus::FAILED) {
                $failures++;
                $this->error(sprintf('%s: %s', $label, $status->value));
                continue;
            }

            $this->line(sprintf('%s: %s', $label, $status->value));
        }

        return $failures > 0 ? self::FAILURE : self::SUCCESS;
    }

    /**
     * @return array<string, array{account_id: ?string, platform: ?StripePlatform, source: string}>
     */
    private function collectTargets(): array
    {
        $connected = [];

        /** @var AccountStripePlatformDomainObject $row */
        foreach ($this->accountStripePlatformRepository->findWhere([['stripe_account_id', 'not null', null]]) as $row) {
            if ($this->canCharge($row->getStripeSetupCompletedAt(), $row->getStripeAccountDetails())) {
                $connected[] = [$row->getStripeAccountId(), $row->getStripeConnectPlatform(), 'account ' . $row->getAccountId()];
            }
        }

        /** @var OrganizerStripePlatformDomainObject $row */
        foreach ($this->organizerStripePlatformRepository->findWhere([['stripe_account_id', 'not null', null]]) as $row) {
            if ($this->canCharge($row->getStripeSetupCompletedAt(), $row->getStripeAccountDetails())) {
                $connected[] = [$row->getStripeAccountId(), $row->getStripeConnectPlatform(), 'organizer ' . $row->getOrganizerId()];
            }
        }

        $targets = [];

        $platforms = array_unique(array_merge([null], array_column($connected, 1)), SORT_REGULAR);
        foreach ($platforms as $platformValue) {
            $platform = StripePlatform::fromString($platformValue);
            $targets['platform:' . ($platform?->value ?? '')] ??= [
                'account_id' => null,
                'platform' => $platform,
                'source' => 'platform',
            ];
        }

        foreach ($connected as [$accountId, $platformValue, $source]) {
            $targets['account:' . $accountId] ??= [
                'account_id' => $accountId,
                'platform' => StripePlatform::fromString($platformValue),
                'source' => $source,
            ];
        }

        return $targets;
    }

    private function canCharge(?string $setupCompletedAt, array|string|null $details): bool
    {
        if ($setupCompletedAt !== null) {
            return true;
        }

        if (is_string($details)) {
            $details = json_decode($details, true);
        }

        return is_array($details) && ($details['charges_enabled'] ?? false) === true;
    }
}
