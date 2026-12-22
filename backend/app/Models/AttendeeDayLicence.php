<?php

namespace HiEvents\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Without SoftDeletes: a reservation's licences are rewritten each time its participants change.
 */
class AttendeeDayLicence extends BaseModel
{
    protected function getCastMap(): array
    {
        return [
            'amount' => 'float',
            'tax' => 'float',
            'collected' => 'float',
            'is_under_free_age' => 'boolean',
        ];
    }

    public function attendee(): BelongsTo
    {
        return $this->belongsTo(Attendee::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
