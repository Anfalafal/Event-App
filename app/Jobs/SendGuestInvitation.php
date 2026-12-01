<?php

namespace App\Jobs;

use App\Mail\GuestInvitation;
use App\Models\Attendance;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

/**
 * Sends one invitation and only then stamps email_sent_at, so a queued but
 * unsent invitation is never marked as delivered.
 */
class SendGuestInvitation implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public int $attendanceId) {}

    public function handle(): void
    {
        $attendance = Attendance::with(['guest', 'event'])->find($this->attendanceId);

        if (! $attendance || ! $attendance->guest || blank($attendance->guest->email)) {
            return;
        }

        Mail::to($attendance->guest->email)->send(
            new GuestInvitation($attendance->guest, $attendance->event, $attendance->qr_token)
        );

        $attendance->forceFill(['email_sent_at' => now()])->save();
    }
}
