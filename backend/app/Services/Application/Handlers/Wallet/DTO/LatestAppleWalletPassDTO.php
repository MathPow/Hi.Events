<?php

declare(strict_types=1);

namespace HiEvents\Services\Application\Handlers\Wallet\DTO;

use Carbon\Carbon;
use HiEvents\DataTransferObjects\BaseDataObject;
use HiEvents\Services\Infrastructure\Wallet\DTO\WalletFileDTO;

class LatestAppleWalletPassDTO extends BaseDataObject
{
    public function __construct(
        public readonly Carbon         $updatedAt,
        /** Null when the iPhone already has this version. */
        public readonly ?WalletFileDTO $file,
    )
    {
    }
}
