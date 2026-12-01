@inject('qr', 'App\Services\QrCodeService')

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">Tamu: {{ $event->name }}</h2>
                <p class="text-sm text-gray-500">{{ $event->event_date->translatedFormat('l, j F Y') }}</p>
            </div>
            <a href="{{ route('admin.events.guests.create', $event) }}"
               class="inline-flex items-center rounded-md bg-gray-800 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-gray-700">
                Tambah Tamu
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @include('partials.flash')

            <form method="POST" action="{{ route('admin.events.invitations.store', $event) }}" x-data="{ all: false }">
                @csrf
                <input type="hidden" name="mode" value="selected">

                <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-6 py-4">
                        <p class="text-sm text-gray-600">{{ $guests->count() }} tamu terdaftar di event ini.</p>
                        <div class="flex items-center gap-3">
                            <label class="flex items-center gap-2 text-sm text-gray-600">
                                <input type="checkbox" x-model="all" @change="$el.closest('form').querySelectorAll('input[name=\'guest_ids[]\']').forEach(c => c.checked = all)"
                                       class="rounded border-gray-300 text-indigo-600 shadow-sm">
                                Pilih semua
                            </label>
                            <x-primary-button>Kirim ke terpilih</x-primary-button>
                        </div>
                    </div>

                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                            <tr>
                                <th class="px-4 py-3"></th>
                                <th class="px-4 py-3">Tamu</th>
                                <th class="px-4 py-3">Kontak</th>
                                <th class="px-4 py-3">Check-in</th>
                                <th class="px-4 py-3">Email</th>
                                <th class="px-4 py-3">QR</th>
                                <th class="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @forelse ($guests as $guest)
                                <tr>
                                    <td class="px-4 py-4">
                                        <input type="checkbox" name="guest_ids[]" value="{{ $guest->id }}"
                                               class="rounded border-gray-300 text-indigo-600 shadow-sm">
                                    </td>
                                    <td class="px-4 py-4">
                                        <a href="{{ route('admin.guests.show', $guest) }}" class="font-medium text-gray-900 hover:underline">
                                            {{ $guest->name }}
                                        </a>
                                    </td>
                                    <td class="px-4 py-4 text-gray-500">
                                        <div>{{ $guest->email ?: 'Tanpa email' }}</div>
                                        <div class="text-xs">{{ $guest->phone ?: '' }}</div>
                                    </td>
                                    <td class="px-4 py-4">
                                        @if ($guest->pivot->checked_in_at)
                                            <span class="inline-flex rounded-full bg-green-100 px-2 py-0.5 text-xs font-medium text-green-700">
                                                {{ $guest->pivot->checked_in_at->format('d M H:i') }}
                                            </span>
                                        @else
                                            <span class="inline-flex rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-600">Belum</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4 text-xs text-gray-500">
                                        {{ $guest->pivot->email_sent_at?->format('d M Y H:i') ?? 'Belum terkirim' }}
                                    </td>
                                    <td class="px-4 py-4">
                                        <details>
                                            <summary class="cursor-pointer text-sm text-indigo-600 hover:text-indigo-800">Lihat QR</summary>
                                            <div class="mt-2 w-40 rounded border border-gray-200 bg-white p-2">
                                                {!! $qr->svg($guest->pivot->qr_token, 140) !!}
                                                <p class="mt-1 break-all text-[10px] leading-tight text-gray-400">{{ $guest->pivot->qr_token }}</p>
                                            </div>
                                        </details>
                                    </td>
                                    <td class="px-4 py-4">
                                        <div class="flex items-center justify-end gap-3">
                                            <button type="submit" form="regen-{{ $guest->id }}" class="text-sm text-amber-600 hover:text-amber-800">Regenerate QR</button>
                                            <button type="submit" form="detach-{{ $guest->id }}" class="text-sm text-red-600 hover:text-red-800">Keluarkan</button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-6 py-10 text-center text-gray-500">
                                        Event ini belum punya tamu. Klik "Tambah Tamu" untuk memilih dari daftar atau membuat tamu baru.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </form>

            @foreach ($guests as $guest)
                <form id="regen-{{ $guest->id }}" method="POST" action="{{ route('admin.events.guests.qr', [$event, $guest]) }}"
                      onsubmit="return confirm('Buat QR baru untuk {{ $guest->name }}? QR lama tidak akan berlaku lagi.');">
                    @csrf
                </form>
                <form id="detach-{{ $guest->id }}" method="POST" action="{{ route('admin.events.guests.destroy', [$event, $guest]) }}"
                      onsubmit="return confirm('Keluarkan {{ $guest->name }} dari event ini?');">
                    @csrf
                    @method('DELETE')
                </form>
            @endforeach
        </div>
    </div>
</x-app-layout>
