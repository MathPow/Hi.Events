<?php

declare(strict_types=1);

namespace HiEvents\Services\Domain\Payment\Stripe;

use HiEvents\DomainObjects\Enums\PaymentMethodDomainRegistrationStatus;
use HiEvents\DomainObjects\Enums\StripePlatform;
use HiEvents\Services\Infrastructure\Stripe\StripeClientFactory;
use Illuminate\Config\Repository;
use Psr\Log\LoggerInterface;
use Stripe\PaymentMethodDomain;
use Throwable;

/**
 * Apple Pay and Google Pay only show in the Payment Element on a domain registered on the account
 * that runs the charge: the platform, and each connected account for direct charges.
 */
class StripePaymentMethodDomainService
{
    public function __construct(
        private readonly StripeClientFactory $stripeClientFactory,
        private readonly Repository          $config,
        private readonly LoggerInterface     $logger,
    )
    {
    }

    public function getDomain(): ?string
    {
        $host = parse_url((string)$this->config->get('app.frontend_url'), PHP_URL_HOST);

        if (!is_string($host) || $host === '') {
            return null;
        }

        $host = strtolower($host);

        if (!str_contains($host, '.') || filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return null;
        }

        return $host;
    }

    public function register(?string $stripeAccountId, ?StripePlatform $platform = null): PaymentMethodDomainRegistrationStatus
    {
        $domain = $this->getDomain();

        if ($domain === null) {
            $this->logger->info('No public frontend domain to register as a Stripe payment method domain', [
                'frontend_url' => $this->config->get('app.frontend_url'),
            ]);

            return PaymentMethodDomainRegistrationStatus::SKIPPED;
        }

        $opts = $stripeAccountId === null ? null : ['stripe_account' => $stripeAccountId];

        try {
            $paymentMethodDomains = $this->stripeClientFactory->createForPlatform($platform)->paymentMethodDomains;

            /** @var PaymentMethodDomain|null $existing */
            $existing = $paymentMethodDomains->all(['domain_name' => $domain, 'limit' => 1], $opts)->data[0] ?? null;

            if ($existing === null) {
                $paymentMethodDomains->create(['domain_name' => $domain, 'enabled' => true], $opts);

                $this->logger->info('Registered Stripe payment method domain', [
                    'domain' => $domain,
                    'stripe_account_id' => $stripeAccountId,
                ]);

                return PaymentMethodDomainRegistrationStatus::CREATED;
            }

            $wasEnabled = $existing->enabled === true;

            if (!$wasEnabled) {
                $existing = $paymentMethodDomains->update($existing->id, ['enabled' => true], $opts);
            }

            if (($existing->apple_pay->status ?? null) !== 'active') {
                $paymentMethodDomains->validate($existing->id, null, $opts);

                $this->logger->info('Validated Stripe payment method domain', [
                    'domain' => $domain,
                    'stripe_account_id' => $stripeAccountId,
                ]);

                return PaymentMethodDomainRegistrationStatus::VALIDATED;
            }

            return $wasEnabled
                ? PaymentMethodDomainRegistrationStatus::ALREADY_ACTIVE
                : PaymentMethodDomainRegistrationStatus::VALIDATED;
        } catch (Throwable $exception) {
            $this->logger->warning('Could not register Stripe payment method domain: ' . $exception->getMessage(), [
                'domain' => $domain,
                'stripe_account_id' => $stripeAccountId,
                'platform' => $platform?->value,
            ]);

            return PaymentMethodDomainRegistrationStatus::FAILED;
        }
    }
}
