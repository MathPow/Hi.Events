<?php

declare(strict_types=1);

namespace HiEvents\Services\Application\Handlers\Wallet;

use HiEvents\Services\Domain\Wallet\DTO\UpdatedWalletPassesDTO;
use HiEvents\Services\Domain\Wallet\WalletPassUpdateService;

/** Which passes of an iPhone changed. */
class GetUpdatedAppleWalletPassesHandler
{
    public function __construct(
        private readonly WalletPassUpdateService $walletPassUpdateService,
    )
    {
    }

    public function handle(string $deviceLibraryIdentifier, ?int $since): ?UpdatedWalletPassesDTO
    {
        return $this->walletPassUpdateService->updatedPasses($deviceLibraryIdentifier, $since);
    }
}
