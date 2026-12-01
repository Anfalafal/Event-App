<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\Guest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class EventGuestController extends Controller
{
    public function index(Event $event): View
    {
        $guests = $event->guests()
            ->orderBy('name')
            ->get();

        return view('admin.events.guests.index', compact('event', 'guests'));
    }

    public function create(Event $event): View
    {
        $attachedIds = $event->attendances()->pluck('guest_id')->all();

        $available = Guest::query()
            ->whereNotIn('id', $attachedIds)
            ->orderBy('name')
            ->get();

        return view('admin.events.guests.create', compact('event', 'available', 'attachedIds'));
    }

    public function store(Request $request, Event $event): RedirectResponse
    {
        $data = $request->validate([
            'guest_ids' => ['array'],
            'guest_ids.*' => ['integer', 'exists:guests,id'],
            'name' => ['nullable', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
        ], [
            'email.email' => 'Format email tamu baru tidak valid.',
        ]);

        $ids = collect($data['guest_ids'] ?? []);

        if ($request->filled('name')) {
            $guest = filled($data['email'] ?? null)
                ? Guest::firstOrCreate(
                    ['email' => $data['email']],
                    ['name' => $data['name'], 'phone' => $data['phone'] ?? null]
                )
                : Guest::create([
                    'name' => $data['name'],
                    'email' => null,
                    'phone' => $data['phone'] ?? null,
                ]);

            $ids->push($guest->id);
        }

        $ids = $ids->unique()->values()->all();

        if ($ids === []) {
            return back()
                ->withInput()
                ->with('error', 'Pilih tamu dari daftar atau isi nama tamu baru.');
        }

        $before = $event->guestCount();

        // syncWithoutDetaching keeps existing pivot rows (and their QR tokens)
        // intact while adding only the guests that are new to this event.
        $event->guests()->syncWithoutDetaching($ids);

        $added = $event->guestCount() - $before;

        return redirect()
            ->route('admin.events.guests.index', $event)
            ->with('status', $added.' tamu ditambahkan ke event "'.$event->name.'".');
    }

    public function destroy(Event $event, Guest $guest): RedirectResponse
    {
        $event->guests()->detach($guest->id);

        return redirect()
            ->route('admin.events.guests.index', $event)
            ->with('status', 'Tamu "'.$guest->name.'" dikeluarkan dari event.');
    }

    /**
     * Rotate the token so the previously printed/invited QR stops working.
     */
    public function regenerateQr(Event $event, Guest $guest): RedirectResponse
    {
        $attendance = Attendance::query()
            ->where('event_id', $event->id)
            ->where('guest_id', $guest->id)
            ->firstOrFail();

        $attendance->forceFill(['qr_token' => Str::random(32)])->save();

        return back()->with('status', 'QR untuk "'.$guest->name.'" sudah diperbarui. QR lama tidak berlaku lagi.');
    }
}
