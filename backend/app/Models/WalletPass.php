<?php

namespace HiEvents\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

/** A ticket kept in a phone's wallet. */
class WalletPass extends BaseModel
{
    public function wallet_pass_devices(): HasMany
    {
        return $this->hasMany(WalletPassDevice::class);
    }
}
