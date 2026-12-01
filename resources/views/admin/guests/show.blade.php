<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $guest->name }}</h2>
                <p class="text-sm text-gray-500">
                    {{ $guest->email ?: 'Tanpa email' }} @if ($guest->phone) &middot; {{ $guest->phone }} @endif
                </p>
            </div>
            <a href="{{ route('admin.guests.edit', $guest) }}"
               class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 hover:bg-gray-50">
                Edit Tamu
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
            @include('partials.flash')

            <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                <div class="border-b border-gray-100 px-6 py-4">
                    <h3 class="text-base font-semibold text-gray-900">Riwayat event</h3>
                    <p class="text-sm text-gray-500">Semua event yang pernah diikuti tamu ini.</p>
                </div>

                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                        <tr>
                            <th class="px-6 py-3">Event</th>
                            <th class="px-6 py-3">Tanggal</th>
                            <th class="px-6 py-3">Check-in</th>
                            <th class="px-6 py-3">Email undangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                        @forelse ($guest->events as $event)
                            <tr>
                                <td class="px-6 py-4">
                                    <a href="{{ route('admin.events.show', $event) }}" class="font-medium text-gray-900 hover:underline">
                                        {{ $event->name }}
                                    </a>
                                </td>
                                <td class="px-6 py-4 text-gray-700">{{ $event->event_date->translatedFormat('j M Y') }}</td>
                                <td class="px-6 py-4">
                                    @if ($event->pivot->checked_in_at)
                                        <span class="inline-flex rounded-full bg-green-100 px-2 py-0.5 text-xs font-medium text-green-700">
                                            {{ $event->pivot->checked_in_at->format('d M Y H:i') }}
                                        </span>
                                    @else
                                        <span class="inline-flex rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-600">Belum hadir</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-xs text-gray-500">
                                    {{ $event->pivot->email_sent_at?->format('d M Y H:i') ?? 'Belum terkirim' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-10 text-center text-gray-500">
                                    Tamu ini belum terdaftar di event mana pun.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
