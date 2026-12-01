<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Daftar Event</h2>
            <a href="{{ route('admin.events.create') }}"
               class="inline-flex items-center rounded-md bg-gray-800 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-gray-700">
                Event Baru
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @include('partials.flash')

            <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                        <tr>
                            <th class="px-6 py-3">Event</th>
                            <th class="px-6 py-3">Tanggal</th>
                            <th class="px-6 py-3">Lokasi</th>
                            <th class="px-6 py-3">Tamu</th>
                            <th class="px-6 py-3">Check-in</th>
                            <th class="px-6 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                        @forelse ($events as $event)
                            <tr>
                                <td class="px-6 py-4">
                                    <a href="{{ route('admin.events.show', $event) }}" class="font-medium text-gray-900 hover:underline">
                                        {{ $event->name }}
                                    </a>
                                    @if ($event->isToday())
                                        <span class="ms-2 inline-flex rounded-full bg-green-100 px-2 py-0.5 text-xs font-medium text-green-700">Hari ini</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-gray-700">{{ $event->event_date->translatedFormat('j M Y') }}</td>
                                <td class="px-6 py-4 text-gray-500">{{ $event->location ?: '-' }}</td>
                                <td class="px-6 py-4 text-gray-700">{{ $event->guest_count }}</td>
                                <td class="px-6 py-4 text-gray-700">
                                    {{ $event->checked_in_count }} / {{ $event->guest_count }}
                                </td>
                                <td class="px-6 py-4 text-end">
                                    <div class="flex items-center justify-end gap-3">
                                        <a href="{{ route('admin.events.guests.index', $event) }}" class="text-sm text-gray-600 hover:text-gray-900">Tamu &amp; QR</a>
                                        <a href="{{ route('admin.events.edit', $event) }}" class="text-sm text-gray-600 hover:text-gray-900">Edit</a>
                                        <form method="POST" action="{{ route('admin.events.destroy', $event) }}"
                                              onsubmit="return confirm('Hapus event ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-sm text-red-600 hover:text-red-800">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-10 text-center text-gray-500">
                                    Belum ada event. Buat event pertama untuk mulai menambahkan tamu.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
