<?php

namespace HiEvents\Services\Application\Handlers\Order\Payment\Stripe;

use Brick\Math\Exception\MathException;
use Brick\Math\Exception\NumberFormatException;
use Brick\Math\Exception\RoundingNecessaryException;
use Brick\Money\Exception\UnknownCurrencyException;
use HiEvents\DomainObjects\AccountConfigurationDomainObject;
use HiEvents\DomainObjects\AccountStripePlatformDomainObject;
use HiEvents\DomainObjects\AccountVatSettingDomainObject;
use HiEvents\DomainObjects\EventDomainObject;
use HiEvents\DomainObjects\Generated\StripePaymentDomainObjectAbstract;
use HiEvents\DomainObjects\OrderItemDomainObject;
use HiEvents\DomainObjects\Status\OrderStatus;
use HiEvents\DomainObjects\StripePaymentDomainObject;
use HiEvents\Exceptions\ResourceConflictException;
use HiEvents\Exceptions\Stripe\CreatePaymentIntentFailedException;
use HiEvents\Exceptions\UnauthorizedException;
use HiEvents\Repository\Eloquent\Value\Relationship;
use HiEvents\Repository\Interfaces\AccountRepositoryInterface;
use HiEvents\Repository\Interfaces\OrderRepositoryInterface;
use HiEvents\Repository\Interfaces\StripePaymentsRepositoryInterface;
use HiEvents\Services\Domain\Payment\Stripe\DTOs\CreatePaymentIntentRequestDTO;
use HiEvents\Services\Domain\Payment\Stripe\StripePayeeResolutionService;
use HiEvents\Services\Domain\Payment\Stripe\DTOs\CreatePaymentIntentResponseDTO;
use HiEvents\Services\Domain\Payment\Stripe\StripePaymentIntentCreationService;
use HiEvents\Services\Infrastructure\Session\CheckoutSessionManagementService;
use HiEvents\Services\Infrastructure\Stripe\StripeClientFactory;
use HiEvents\Services\Infrastructure\Stripe\StripeConfigurationService;
use HiEvents\Values\MoneyValue;
use Illuminate\Config\Repository;
use Illuminate\Support\Str;
use Stripe\Exception\ApiErrorException;
use Throwable;

readonly class CreatePaymentIntentHandler
{
    public function __construct(
        private OrderRepositoryInterface           $orderRepository,
        private StripePaymentIntentCreationService $stripePaymentService,
        private CheckoutSessionManagementService   $sessionIdentifierService,
        private StripePaymentsRepositoryInterface  $stripePaymentsRepository,
        private AccountRepositoryInterface         $accountRepository,
        private StripeClientFactory                $stripeClientFactory,
        private StripeConfigurationService         $stripeConfigurationService,
        private StripePayeeResolutionService       $payeeResolutionService,
        private Repository                         $config,
    )
    {
    }

    /**
     * @param string $orderShortId
     * @return CreatePaymentIntentResponseDTO
     * @throws CreatePaymentIntentFailedException
     * @throws MathException
     * @throws NumberFormatException
     * @throws RoundingNecessaryException
     * @throws UnknownCurrencyException
     * @throws ApiErrorException
     * @throws Throwable
     */
    public function handle(string $orderShortId): CreatePaymentIntentResponseDTO
    {
        $order = $this->orderRepository
            ->loadRelation(new Relationship(OrderItemDomainObject::class))
            ->loadRelation(new Relationship(StripePaymentDomainObject::class, name: 'stripe_payment'))
            ->loadRelation(new Relationship(EventDomainObject::class, name: 'event'))
            ->findByShortId($orderShortId);

        if (!$order || !$this->sessionIdentifierService->verifySession($order->getSessionId())) {
            throw new UnauthorizedException(__('Sorry, we could not verify your session. Please create a new order.'));
        }

        if ($order->getStatus() !== OrderStatus::RESERVED->name || $order->isReservedOrderExpired()) {
            throw new ResourceConflictException(__('This order has expired or can no longer be paid. Please start a new order.'));
        }

        if ($order->getEvent()?->isCancelled()) {
            throw new ResourceConflictException(__('This event has been cancelled. Tickets are no longer on sale.'));
        }

        $account = $this->accountRepository
            ->loadRelation(new Relationship(
                domainObject: AccountConfigurationDomainObject::class,
                name: 'configuration',
            ))
            ->loadRelation(AccountStripePlatformDomainObject::class)
            ->loadRelation(new Relationship(
                domainObject: AccountVatSettingDomainObject::class,
                name: 'account_vat_setting',
            ))
            ->findByEventId($order->getEventId());

        // L'organisateur qui a branche son propre Stripe encaisse chez lui; sinon
        // c'est le compte de la billetterie, pour ne pas perdre la vente.
        $payee = $this->payeeResolutionService->resolveForOrganizer(
            organizerId: $order->getEvent()?->getOrganizerId(),
            account: $account,
        );

        $stripePlatform = $payee->platform
            ?? $this->stripeConfigurationService->getPrimaryPlatform();

        $stripeAccountId = $payee->stripeAccountId;

        // Sans compte Connect, l'argent arriverait sur le compte Stripe de la
        // plateforme: elle deviendrait le vendeur d'un inconnu (remboursements,
        // contestations). Seul un compte approuve par un superadmin y a droit.
        $chargesPlatformAccount = !$this->config->get('app.saas_mode_enabled') || $stripeAccountId === null;

        if ($chargesPlatformAccount && !$account->getPlatformPaymentsAllowed()) {
            throw new CreatePaymentIntentFailedException(
                __('This organizer has not finished setting up online payments yet. Please contact the organizer.')
            );
        }

        // If no platform is configured, we can still process payments with regular Stripe keys
        if (!$stripePlatform) {
            $stripePlatform = null; // This will use default keys in StripeClientFactory
        }

        $stripeClient = $this->stripeClientFactory->createForPlatform($stripePlatform);
        $publicKey = $this->stripeConfigurationService->getPublicKey($stripePlatform);

        // If we already have a Stripe session then re-fetch the client secret
        if ($order->getStripePayment() !== null) {
            $clientSecret = $this->stripePaymentService->reusablePaymentIntentClientSecretWithClient(
                $stripeClient,
                $order->getStripePayment()->getPaymentIntentId(),
                MoneyValue::fromFloat($order->getTotalGross(), $order->getCurrency())->toMinorUnit(),
                $stripeAccountId,
            );

            if ($clientSecret !== null) {
                return new CreatePaymentIntentResponseDTO(
                    paymentIntentId: $order->getStripePayment()->getPaymentIntentId(),
                    clientSecret: $clientSecret,
                    accountId: $stripeAccountId,
                    stripePlatform: $stripePlatform,
                    publicKey: $publicKey,
                );
            }

            $this->stripePaymentsRepository->deleteWhere([
                StripePaymentDomainObjectAbstract::ORDER_ID => $order->getId(),
            ]);
        }

        $description = __(':item_count item(s) for event: :event_name (Order :order_short_id)', [
            'event_name' => Str::limit($order->getEvent()?->getTitle() ?? __('Event'), 75),
            'order_short_id' => $orderShortId,
            'item_count' => $order->getOrderItems()->sum(fn(OrderItemDomainObject $item) => $item->getQuantity()),
        ]);

        $paymentIntent = $this->stripePaymentService->createPaymentIntentWithClient(
            $stripeClient,
            CreatePaymentIntentRequestDTO::fromArray([
                'amount' => MoneyValue::fromFloat($order->getTotalGross(), $order->getCurrency()),
                'currencyCode' => $order->getCurrency(),
                'account' => $account,
                'order' => $order,
                'stripeAccountId' => $stripeAccountId,
                'vatSettings' => $account->getAccountVatSetting(),
                'description' => Str::limit($description, 997),
            ])
        );

        $applicationFeeData = $paymentIntent->applicationFeeData;

        $this->stripePaymentsRepository->create([
            StripePaymentDomainObjectAbstract::ORDER_ID => $order->getId(),
            StripePaymentDomainObjectAbstract::PAYMENT_INTENT_ID => $paymentIntent->paymentIntentId,
            StripePaymentDomainObjectAbstract::CONNECTED_ACCOUNT_ID => $stripeAccountId,
            StripePaymentDomainObjectAbstract::APPLICATION_FEE_GROSS => $applicationFeeData?->grossApplicationFee?->toMinorUnit() ?? 0,
            StripePaymentDomainObjectAbstract::APPLICATION_FEE_NET => $applicationFeeData?->netApplicationFee?->toMinorUnit() ?? 0,
            StripePaymentDomainObjectAbstract::APPLICATION_FEE_VAT => $applicationFeeData?->applicationFeeVatAmount?->toMinorUnit() ?? 0,
            StripePaymentDomainObjectAbstract::APPLICATION_FEE_VAT_RATE => $applicationFeeData?->applicationFeeVatRate,
            StripePaymentDomainObjectAbstract::CURRENCY => strtoupper($order->getCurrency()),
            StripePaymentDomainObjectAbstract::STRIPE_PLATFORM => $stripePlatform?->value,
        ]);

        return new CreatePaymentIntentResponseDTO(
            paymentIntentId: $paymentIntent->paymentIntentId,
            clientSecret: $paymentIntent->clientSecret,
            accountId: $paymentIntent->accountId,
            applicationFeeData: $paymentIntent->applicationFeeData,
            stripePlatform: $stripePlatform,
            publicKey: $publicKey,
        );
    }
}
