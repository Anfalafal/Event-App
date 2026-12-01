<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\GuestRequest;
use App\Models\Guest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GuestController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        $guests = Guest::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%')
                        ->orWhere('phone', 'like', '%'.$search.'%');
                });
            })
            ->withCount('attendances')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.guests.index', [
            'guests' => $guests,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('admin.guests.create');
    }

    public function store(GuestRequest $request): RedirectResponse
    {
        $guest = Guest::create($request->validated());

        return redirect()
            ->route('admin.guests.show', $guest)
            ->with('status', 'Tamu "'.$guest->name.'" berhasil ditambahkan.');
    }

    public function show(Guest $guest): View
    {
        $guest->load([
            'events' => fn ($query) => $query->orderByDesc('event_date'),
        ]);

        return view('admin.guests.show', compact('guest'));
    }

    public function edit(Guest $guest): View
    {
        return view('admin.guests.edit', compact('guest'));
    }

    public function update(GuestRequest $request, Guest $guest): RedirectResponse
    {
        $guest->update($request->validated());

        return redirect()
            ->route('admin.guests.show', $guest)
            ->with('status', 'Data tamu berhasil diperbarui.');
    }

    public function destroy(Guest $guest): RedirectResponse
    {
        $attached = $guest->attendances()->count();

        if ($attached > 0) {
            return redirect()
                ->route('admin.guests.index')
                ->with('error', 'Tamu "'.$guest->name.'" masih terdaftar di '.$attached.' event. Keluarkan tamu dari event tersebut terlebih dahulu.');
        }

        $guest->delete();

        return redirect()
            ->route('admin.guests.index')
            ->with('status', 'Tamu berhasil dihapus.');
    }
}
