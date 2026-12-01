<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendGuestInvitation;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EventInvitationController extends Controller
{
    public function store(Request $request, Event $event): RedirectResponse
    {
        $data = $request->validate([
            'mode' => ['required', 'in:unsent,selected,all'],
            'guest_ids' => ['array'],
            'guest_ids.*' => ['integer'],
        ]);

        $query = $event->attendances()->with('guest');

        if ($data['mode'] === 'unsent') {
            $query->whereNull('email_sent_at');
        }

        if ($data['mode'] === 'selected') {
            $query->whereIn('guest_id', $data['guest_ids'] ?? []);
        }

        $attendances = $query->get();

        if ($attendances->isEmpty()) {
            return back()->with('error', 'Tidak ada tamu yang cocok dengan pilihan pengiriman.');
        }

        $queued = 0;
        $skipped = 0;

        foreach ($attendances as $attendance) {
            if (blank($attendance->guest?->email)) {
                $skipped++;

                continue;
            }

            SendGuestInvitation::dispatch($attendance->id);
            $queued++;
        }

        $message = $queued.' undangan masuk antrean pengiriman.';

        if ($skipped > 0) {
            $message .= ' '.$skipped.' tamu tanpa email dilewati.';
        }

        return back()->with('status', $message.' Pastikan queue worker berjalan agar email benar-benar terkirim.');
    }
}
