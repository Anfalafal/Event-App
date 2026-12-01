<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'event_date', 'location'])]
class Event extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
        ];
    }

    public function guests(): BelongsToMany
    {
        return $this->belongsToMany(Guest::class)
            ->using(Attendance::class)
            ->withPivot(['id', 'qr_token', 'checked_in_at', 'email_sent_at'])
            ->withTimestamps();
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function guestCount(): int
    {
        return $this->attendances()->count();
    }

    public function checkedInCount(): int
    {
        return $this->attendances()->whereNotNull('checked_in_at')->count();
    }

    public function isToday(): bool
    {
        return $this->event_date->isSameDay(today());
    }
}
