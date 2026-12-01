<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Event;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScanController extends Controller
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

        return view('petugas.events.index', compact('events'));
    }

    public function show(Event $event): View
    {
        return view('petugas.scan.show', compact('event'));
    }

    /**
     * The single check-in endpoint for both camera scans and typed tokens.
     */
    public function checkIn(Request $request, Event $event): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:128'],
            'confirm_outside_date' => ['sometimes', 'boolean'],
        ]);

        $token = trim($data['token']);

        $attendance = Attendance::query()
            ->with('guest')
            ->where('event_id', $event->id)
            ->where('qr_token', $token)
            ->first();

        if (! $attendance) {
            $other = Attendance::query()
                ->with('event')
                ->where('qr_token', $token)
                ->first();

            if ($other) {
                return response()->json([
                    'status' => 'wrong_event',
                    'message' => 'QR ini milik event "'.$other->event->name.'", bukan "'.$event->name.'".',
                ]);
            }

            return response()->json([
                'status' => 'invalid',
                'message' => 'QR tidak dikenali.',
            ]);
        }

        $guestName = $attendance->guest->name;

        if ($attendance->checked_in_at) {
            return response()->json([
                'status' => 'already',
                'guest' => $guestName,
                'checked_in_at' => $attendance->checked_in_at->format('d M Y H:i'),
                'message' => 'Tamu sudah check-in pada '.$attendance->checked_in_at->format('d M Y H:i').'.',
            ]);
        }

        $outsideDate = ! $event->isToday();

        if ($outsideDate && ! $request->boolean('confirm_outside_date')) {
            return response()->json([
                'status' => 'date_warning',
                'requires_confirmation' => true,
                'guest' => $guestName,
                'token' => $token,
                'message' => 'Hari ini bukan tanggal event ('.$event->event_date->translatedFormat('j F Y').'). Tetap check-in tamu ini?',
            ]);
        }

        // Atomic: the update only succeeds while checked_in_at is still NULL, so
        // two phones scanning the same QR at once cannot both win.
        $updated = Attendance::query()
            ->whereKey($attendance->id)
            ->whereNull('checked_in_at')
            ->update([
                'checked_in_at' => now(),
                'updated_at' => now(),
            ]);

        if ($updated !== 1) {
            $fresh = $attendance->fresh();

            return response()->json([
                'status' => 'already',
                'guest' => $guestName,
                'checked_in_at' => $fresh?->checked_in_at?->format('d M Y H:i'),
                'message' => 'Tamu ini baru saja di-check-in dari perangkat lain.',
            ]);
        }

        return response()->json([
            'status' => 'valid',
            'guest' => $guestName,
            'checked_in_at' => now()->format('d M Y H:i'),
            'message' => 'Check-in berhasil: '.$guestName.'.',
        ]);
    }

    /**
     * Manual fallback: find this event's guests by name.
     */
    public function search(Request $request, Event $event): JsonResponse
    {
        $term = trim((string) $request->query('q'));

        if (mb_strlen($term) < 2) {
            return response()->json(['guests' => []]);
        }

        $guests = $event->guests()
            ->where('name', 'like', '%'.$term.'%')
            ->orderBy('name')
            ->limit(10)
            ->get();

        return response()->json([
            'guests' => $guests->map(fn ($guest) => [
                'name' => $guest->name,
                'token' => $guest->pivot->qr_token,
                'checked_in' => $guest->pivot->checked_in_at !== null,
                'checked_in_at' => $guest->pivot->checked_in_at?->format('d M Y H:i'),
            ])->values(),
        ]);
    }
}
