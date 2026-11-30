<?php

namespace HiEvents\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A team of an event, for a ticket offered in teams: its members each have their own ticket.
 */
class Team extends BaseModel
{
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function attendees(): HasMany
    {
        return $this->hasMany(Attendee::class)->orderBy('id');
    }
}
