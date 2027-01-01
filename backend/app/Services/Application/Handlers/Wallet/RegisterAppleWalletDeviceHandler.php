<?php

declare(strict_types=1);

namespace HiEvents\Services\Application\Handlers\Wallet;

use HiEvents\Exceptions\ResourceNotFoundException;
use HiEvents\Services\Domain\Wallet\WalletPassUpdateService;

/** An iPhone added a pass and asks to be told of its changes. */
class RegisterAppleWalletDeviceHandler
{
    public function __construct(
        private readonly WalletPassUpdateService $walletPassUpdateService,
    )
    {
    }

    /**
     * @return bool false when it was already registered
     * @throws ResourceNotFoundException
     */
    public function handle(string $serialNumber, string $deviceLibraryIdentifier, string $pushToken): bool
    {
        return $this->walletPassUpdateService->registerDevice($serialNumber, $deviceLibraryIdentifier, $pushToken);
    }
}
