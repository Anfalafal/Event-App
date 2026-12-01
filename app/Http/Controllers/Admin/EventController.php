<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(): View
    {
        $events = Event::query()
            ->withCount([
                'attendances as guest_count',
                'attendances as checked_in_count' => fn ($query) => $query->whereNotNull('checked_in_at'),
            ])
            ->orderByDesc('event_date')
            ->get();

        return view('admin.events.index', compact('events'));
    }

    public function create(): View
    {
        return view('admin.events.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $event = Event::create($this->validated($request));

        return redirect()
            ->route('admin.events.show', $event)
            ->with('status', 'Event "'.$event->name.'" berhasil dibuat.');
    }

    public function show(Event $event): View
    {
        $total = $event->guestCount();
        $checkedIn = $event->checkedInCount();

        return view('admin.events.show', [
            'event' => $event,
            'total' => $total,
            'checkedIn' => $checkedIn,
            'remaining' => $total - $checkedIn,
        ]);
    }

    public function edit(Event $event): View
    {
        return view('admin.events.edit', compact('event'));
    }

    public function update(Request $request, Event $event): RedirectResponse
    {
        $event->update($this->validated($request));

        return redirect()
            ->route('admin.events.show', $event)
            ->with('status', 'Event berhasil diperbarui.');
    }

    public function destroy(Event $event): RedirectResponse
    {
        $guestCount = $event->guestCount();

        if ($guestCount > 0) {
            return redirect()
                ->route('admin.events.index')
                ->with('error', 'Event "'.$event->name.'" masih memiliki '.$guestCount.' tamu. Keluarkan tamu dari event terlebih dahulu sebelum menghapus event.');
        }

        $event->delete();

        return redirect()
            ->route('admin.events.index')
            ->with('status', 'Event berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'event_date' => ['required', 'date'],
            'location' => ['nullable', 'string', 'max:150'],
        ], [
            'name.required' => 'Nama event wajib diisi.',
            'event_date.required' => 'Tanggal event wajib diisi.',
            'event_date.date' => 'Tanggal event tidak valid.',
        ]);
    }
}
