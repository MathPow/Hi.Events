<?php

declare(strict_types=1);

namespace HiEvents\Services\Domain\Wallet;

use Carbon\Carbon;
use HiEvents\DomainObjects\Enums\WalletPlatform;
use HiEvents\DomainObjects\ImageDomainObject;
use HiEvents\DomainObjects\WalletPassDeviceDomainObject;
use HiEvents\DomainObjects\WalletPassDomainObject;
use HiEvents\Exceptions\ResourceNotFoundException;
use HiEvents\Exceptions\WalletPassFailedException;
use HiEvents\Repository\Interfaces\AttendeeRepositoryInterface;
use HiEvents\Repository\Interfaces\WalletPassDeviceRepositoryInterface;
use HiEvents\Repository\Interfaces\WalletPassRepositoryInterface;
use HiEvents\Services\Domain\Wallet\DTO\UpdatedWalletPassesDTO;
use HiEvents\Services\Domain\Wallet\DTO\WalletOrderDTO;
use HiEvents\Services\Domain\Wallet\DTO\WalletTicketDTO;
use HiEvents\Services\Infrastructure\Wallet\ApplePassBuilder;
use HiEvents\Services\Infrastructure\Wallet\AppleWalletPushService;
use HiEvents\Services\Infrastructure\Wallet\GoogleWalletService;
use Illuminate\Support\Collection;
use Illuminate\Support\Traits\Localizable;
use Psr\Log\LoggerInterface;

/**
 * Keeps the passes already in phones up to date: what each one shows is compared with what it should
 * show now, whatever changed (the event, its photo, the organizer, the attendee, the ticket).
 */
class WalletPassUpdateService
{
    use Localizable;

    private const TIME_BUDGET_SECONDS = 25;

    public function __construct(
        private readonly WalletPassRepositoryInterface       $walletPassRepository,
        private readonly WalletPassDeviceRepositoryInterface $deviceRepository,
        private readonly AttendeeRepositoryInterface         $attendeeRepository,
        private readonly WalletPassDataService               $walletPassDataService,
        private readonly AppleWalletPushService              $applePushService,
        private readonly GoogleWalletService                 $googleWalletService,
        private readonly LoggerInterface                     $logger,
    )
    {
    }

    /**
     * An iPhone added the pass: it will be told of its changes.
     *
     * @return bool false when this iPhone was already registered for the pass
     * @throws ResourceNotFoundException
     */
    public function registerDevice(string $serialNumber, string $deviceLibraryIdentifier, string $pushToken): bool
    {
        $pass = $this->findApplePass($serialNumber) ?? $this->createApplePass($serialNumber);
        $where = [
            'wallet_pass_id' => $pass->getId(),
            'device_library_identifier' => $deviceLibraryIdentifier,
        ];

        $device = $this->deviceRepository->findFirstWhere($where);
        if ($device !== null) {
            $this->deviceRepository->updateFromArray($device->getId(), ['push_token' => $pushToken]);

            return false;
        }

        $this->deviceRepository->create([...$where, 'push_token' => $pushToken]);

        return true;
    }

    public function unregisterDevice(string $serialNumber, string $deviceLibraryIdentifier): void
    {
        $pass = $this->findApplePass($serialNumber);
        if ($pass !== null) {
            $this->deviceRepository->deleteWhere([
                'wallet_pass_id' => $pass->getId(),
                'device_library_identifier' => $deviceLibraryIdentifier,
            ]);
        }
    }

    /** The passes of the iPhone that changed since the tag it got last time; null when none did. */
    public function updatedPasses(string $deviceLibraryIdentifier, ?int $since): ?UpdatedWalletPassesDTO
    {
        $passes = $this->walletPassRepository->findForDevice(
            $deviceLibraryIdentifier,
            $since !== null ? Carbon::createFromTimestampUTC($since)->toDateTimeString() : null,
        );
        if ($passes->isEmpty()) {
            return null;
        }

        return new UpdatedWalletPassesDTO(
            serialNumbers: $passes->map(fn(WalletPassDomainObject $pass) => $pass->getSerialNumber())->values()->all(),
            lastUpdated: (string)$passes->max(fn(WalletPassDomainObject $pass) => $this->updatedAt($pass)->getTimestamp()),
        );
    }

    public function findApplePass(string $serialNumber): ?WalletPassDomainObject
    {
        return $this->walletPassRepository->findFirstWhere([
            'platform' => WalletPlatform::APPLE->name,
            'serial_number' => $serialNumber,
        ]);
    }

    public function updatedAt(WalletPassDomainObject $pass): Carbon
    {
        return Carbon::parse($pass->getContentUpdatedAt(), 'UTC');
    }

    /** The tickets of the order were just written to Google: they will follow the event too. */
    public function trackGooglePasses(WalletOrderDTO $order): void
    {
        foreach ($order->tickets as $ticket) {
            $pass = $this->walletPassRepository->findFirstWhere([
                'platform' => WalletPlatform::GOOGLE->name,
                'serial_number' => $ticket->publicId,
            ]);

            if ($pass !== null) {
                $this->walletPassRepository->updateFromArray($pass->getId(), $this->content($this->fingerprint($order, $ticket)));
                continue;
            }

            $attendee = $this->attendeeRepository->findFirst($ticket->attendeeId);
            if ($attendee !== null) {
                $this->createPass(WalletPlatform::GOOGLE, $ticket->publicId, $attendee->getEventId(), $attendee->getOrderId(), $attendee->getId(), $this->fingerprint($order, $ticket));
            }
        }
    }

    /** Checks the passes not looked at for the longest time, and sends out those that changed. */
    public function refresh(int $limit): void
    {
        $startedAt = microtime(true);
        $passes = $this->walletPassRepository->findToCheck($limit);
        if ($passes->isEmpty()) {
            return;
        }

        $orders = $this->walletPassDataService->forPasses($passes);
        $checked = [];
        $changedApplePasses = [];
        $writtenEvents = [];

        foreach ($passes as $pass) {
            if (microtime(true) - $startedAt > self::TIME_BUDGET_SECONDS) {
                break;
            }

            $checked[] = $pass->getId();
            $order = $orders[$pass->getId()] ?? null;
            $fingerprint = $order ? $this->fingerprint($order, $order->tickets[0]) : null;
            if ($fingerprint === null || $fingerprint === $pass->getFingerprint()) {
                continue;
            }

            if ($pass->getPlatform() === WalletPlatform::APPLE->name) {
                $changedApplePasses[] = $pass->getId();
            } elseif (!$this->refreshGooglePass($order, $writtenEvents)) {
                continue;
            }

            $this->walletPassRepository->updateFromArray($pass->getId(), $this->content($fingerprint));
        }

        if ($checked !== []) {
            $this->walletPassRepository->updateWhere(['checked_at' => now()->toDateTimeString()], [['id', 'in', $checked]]);
        }
        $this->notifyDevices($changedApplePasses);
    }

    /** @param array<string, true> $writtenEvents the events already brought up to date in this run */
    private function refreshGooglePass(WalletOrderDTO $order, array &$writtenEvents): bool
    {
        $eventKey = $order->event->eventId . ':' . $order->locale;

        try {
            $this->withLocale($order->locale, fn() => $this->googleWalletService->refresh($order, !isset($writtenEvents[$eventKey])));
        } catch (WalletPassFailedException $exception) {
            $this->logger->warning($exception->getMessage(), ['event_id' => $order->event->eventId]);

            return false;
        }
        $writtenEvents[$eventKey] = true;

        return true;
    }

    /** @param int[] $passIds */
    private function notifyDevices(array $passIds): void
    {
        if ($passIds === []) {
            return;
        }

        $pushTokens = $this->deviceRepository->findWhereIn('wallet_pass_id', $passIds)
            ->map(fn(WalletPassDeviceDomainObject $device) => $device->getPushToken())
            ->all();

        try {
            $deadTokens = $this->applePushService->notify($pushTokens);
        } catch (WalletPassFailedException $exception) {
            $this->logger->error($exception->getMessage());

            return;
        }

        if ($deadTokens !== []) {
            $this->deviceRepository->deleteWhere([['push_token', 'in', $deadTokens]]);
        }
    }

    /**
     * @throws ResourceNotFoundException
     */
    private function createApplePass(string $serialNumber): WalletPassDomainObject
    {
        $attendee = $this->attendeeRepository->findFirstWhere(['public_id' => $serialNumber]);
        if ($attendee === null) {
            throw new ResourceNotFoundException(__('Order not found'));
        }

        $pass = $this->createPass(WalletPlatform::APPLE, $serialNumber, $attendee->getEventId(), $attendee->getOrderId(), $attendee->getId(), '');
        $order = $this->walletPassDataService->forPasses(new Collection([$pass]))[$pass->getId()] ?? null;

        return $order === null ? $pass : $this->walletPassRepository->updateFromArray(
            $pass->getId(),
            ['fingerprint' => $this->fingerprint($order, $order->tickets[0])],
        );
    }

    private function createPass(WalletPlatform $platform, string $serialNumber, int $eventId, int $orderId, int $attendeeId, string $fingerprint): WalletPassDomainObject
    {
        return $this->walletPassRepository->create([
            'platform' => $platform->name,
            'serial_number' => $serialNumber,
            'event_id' => $eventId,
            'order_id' => $orderId,
            'attendee_id' => $attendeeId,
            'checked_at' => now()->toDateTimeString(),
            ...$this->content($fingerprint),
        ]);
    }

    private function content(string $fingerprint): array
    {
        return ['fingerprint' => $fingerprint, 'content_updated_at' => now()->toDateTimeString()];
    }

    /** Everything the pass shows, in the language of the order. */
    private function fingerprint(WalletOrderDTO $order, WalletTicketDTO $ticket): string
    {
        $event = get_object_vars($order->event);
        foreach (['logo', 'cover'] as $image) {
            $event[$image] = $event[$image] instanceof ImageDomainObject ? $event[$image]->getPath() : null;
        }

        return hash('sha256', json_encode([
            ApplePassBuilder::DESIGN_VERSION,
            $order->orderPublicId,
            $order->locale,
            array_filter($event, fn($value) => $value === null || is_scalar($value)),
            [$ticket->publicId, $ticket->holderName, $ticket->ticketName, $ticket->isVoided],
        ], JSON_THROW_ON_ERROR));
    }
}
