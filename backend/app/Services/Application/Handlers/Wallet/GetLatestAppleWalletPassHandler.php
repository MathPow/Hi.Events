<?php

declare(strict_types=1);

namespace HiEvents\Services\Application\Handlers\Wallet;

use Carbon\Carbon;
use HiEvents\Exceptions\ResourceNotFoundException;
use HiEvents\Exceptions\WalletPassFailedException;
use HiEvents\Services\Application\Handlers\Wallet\DTO\LatestAppleWalletPassDTO;
use HiEvents\Services\Domain\Wallet\WalletPassDataService;
use HiEvents\Services\Domain\Wallet\WalletPassUpdateService;
use HiEvents\Services\Infrastructure\Wallet\ApplePassBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Traits\Localizable;

/** The pass as it should look now, for an iPhone that has it already. */
class GetLatestAppleWalletPassHandler
{
    use Localizable;

    public function __construct(
        private readonly WalletPassUpdateService $walletPassUpdateService,
        private readonly WalletPassDataService   $walletPassDataService,
        private readonly ApplePassBuilder        $applePassBuilder,
    )
    {
    }

    /**
     * @throws ResourceNotFoundException
     * @throws WalletPassFailedException
     */
    public function handle(string $serialNumber, ?Carbon $ifModifiedSince): LatestAppleWalletPassDTO
    {
        $pass = $this->walletPassUpdateService->findApplePass($serialNumber);
        if ($pass === null) {
            throw new ResourceNotFoundException(__('Order not found'));
        }

        $updatedAt = $this->walletPassUpdateService->updatedAt($pass);
        if ($ifModifiedSince !== null && $updatedAt->getTimestamp() <= $ifModifiedSince->getTimestamp()) {
            return new LatestAppleWalletPassDTO(updatedAt: $updatedAt, file: null);
        }

        $order = $this->walletPassDataService->forPasses(new Collection([$pass]))[$pass->getId()]
            ?? throw new ResourceNotFoundException(__('Order not found'));

        return new LatestAppleWalletPassDTO(
            updatedAt: $updatedAt,
            file: $this->withLocale($order->locale, fn() => $this->applePassBuilder->build($order)),
        );
    }
}
