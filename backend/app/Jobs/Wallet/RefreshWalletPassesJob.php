<?php

namespace HiEvents\Jobs\Wallet;

use HiEvents\Services\Domain\Wallet\WalletPassUpdateService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/** Every minute, the tickets kept in Apple and Google Wallet follow what changed in their event. */
class RefreshWalletPassesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private const BATCH_SIZE = 200;

    public int $timeout = 55;

    public int $tries = 1;

    public function handle(WalletPassUpdateService $walletPassUpdateService): void
    {
        $walletPassUpdateService->refresh(self::BATCH_SIZE);
    }
}
