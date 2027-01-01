<?php

namespace HiEvents\Repository\Eloquent;

use HiEvents\DomainObjects\WalletPassDeviceDomainObject;
use HiEvents\Models\WalletPassDevice;
use HiEvents\Repository\Interfaces\WalletPassDeviceRepositoryInterface;

/**
 * @extends BaseRepository<WalletPassDeviceDomainObject>
 */
class WalletPassDeviceRepository extends BaseRepository implements WalletPassDeviceRepositoryInterface
{
    protected function getModel(): string
    {
        return WalletPassDevice::class;
    }

    public function getDomainObject(): string
    {
        return WalletPassDeviceDomainObject::class;
    }
}
