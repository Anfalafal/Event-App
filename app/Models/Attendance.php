<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Str;

/**
 * The event_guest pivot, promoted to a real model so the QR token and the
 * check-in state can be queried and updated directly.
 */
class Attendance extends Pivot
{
    protected $table = 'event_guest';

    public $incrementing = true;

    protected function casts(): array
    {
        return [
            'checked_in_at' => 'datetime',
            'email_sent_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // The token exists the moment a guest is attached, whatever code path
        // attached them, and it never derives from the id or the name.
        static::creating(function (Attendance $attendance) {
            $attendance->qr_token ??= Str::random(32);
        });
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }

    public function isCheckedIn(): bool
    {
        return $this->checked_in_at !== null;
    }
}
