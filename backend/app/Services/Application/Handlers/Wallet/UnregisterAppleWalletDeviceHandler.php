<?php

declare(strict_types=1);

namespace HiEvents\Services\Application\Handlers\Wallet;

use HiEvents\Services\Domain\Wallet\WalletPassUpdateService;

/** The pass was removed from an iPhone. */
class UnregisterAppleWalletDeviceHandler
{
    public function __construct(
        private readonly WalletPassUpdateService $walletPassUpdateService,
    )
    {
    }

    public function handle(string $serialNumber, string $deviceLibraryIdentifier): void
    {
        $this->walletPassUpdateService->unregisterDevice($serialNumber, $deviceLibraryIdentifier);
    }
}
