<?php

namespace HiEvents\Repository\Interfaces;

use HiEvents\DomainObjects\WalletPassDomainObject;
use Illuminate\Support\Collection;

/**
 * @extends RepositoryInterface<WalletPassDomainObject>
 */
interface WalletPassRepositoryInterface extends RepositoryInterface
{
    /**
     * The passes still in a wallet whose event is not over, the least recently checked first.
     *
     * @return Collection<int, WalletPassDomainObject>
     */
    public function findToCheck(int $limit): Collection;

    /** @return Collection<int, WalletPassDomainObject> */
    public function findForDevice(string $deviceLibraryIdentifier, ?string $updatedSince): Collection;
}
