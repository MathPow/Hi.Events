<?php

declare(strict_types=1);

namespace HiEvents\Services\Domain\Wallet\DTO;

use HiEvents\DataTransferObjects\BaseDataObject;

class UpdatedWalletPassesDTO extends BaseDataObject
{
    /**
     * @param string[] $serialNumbers
     */
    public function __construct(
        public readonly array  $serialNumbers,
        public readonly string $lastUpdated,
    )
    {
    }
}
