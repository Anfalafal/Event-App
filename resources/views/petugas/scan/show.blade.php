<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">Scan QR: {{ $event->name }}</h2>
                <p class="text-sm text-gray-500">
                    {{ $event->event_date->translatedFormat('l, j F Y') }}
                    @if ($event->location) &middot; {{ $event->location }} @endif
                </p>
            </div>
            <a href="{{ route('petugas.events.index') }}"
               class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 hover:bg-gray-50">
                Ganti Event
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-6"
             id="scan-app"
             data-endpoint="{{ route('petugas.scan.store', $event) }}"
             data-search-endpoint="{{ route('petugas.scan.search', $event) }}">

            @if (! $event->isToday())
                <div class="rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                    Hari ini bukan tanggal event ini ({{ $event->event_date->translatedFormat('j F Y') }}).
                    Setiap check-in akan meminta konfirmasi tambahan.
                </div>
            @endif

            <div id="scan-status" class="hidden"></div>

            <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-semibold text-gray-900">Kamera</h3>
                    <div class="flex gap-2">
                        <button id="scan-start" type="button"
                                class="inline-flex items-center rounded-md bg-gray-800 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-gray-700">
                            Mulai Kamera
                        </button>
                        <button id="scan-stop" type="button"
                                class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 hover:bg-gray-50">
                            Hentikan
                        </button>
                    </div>
                </div>

                <div id="reader" class="mt-4 overflow-hidden rounded-md bg-gray-900" style="min-height: 220px;"></div>

                <p id="camera-help" class="mt-3 text-xs text-gray-500">
                    Kamera hanya aktif pada halaman HTTPS. Saat menguji di HP, buka lewat tautan <code>herd share</code>.
                </p>
            </div>

            <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                <h3 class="text-base font-semibold text-gray-900">Input manual</h3>

                <form id="manual-form" class="mt-3 flex flex-wrap gap-3">
                    <input id="manual-token" type="text" placeholder="Tempel token QR..." autocomplete="off"
                           class="w-full max-w-md rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <button type="submit"
                            class="inline-flex items-center rounded-md bg-gray-800 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-gray-700">
                        Check-in
                    </button>
                </form>

                <div class="mt-6">
                    <label for="guest-search" class="block text-sm font-medium text-gray-700">Cari tamu berdasarkan nama</label>
                    <input id="guest-search" type="search" placeholder="Ketik minimal 2 huruf..." autocomplete="off"
                           class="mt-1 w-full max-w-md rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <div id="guest-results" class="mt-2"></div>
                </div>
            </div>
        </div>
    </div>

    @vite('resources/js/scan.js')
</x-app-layout>
