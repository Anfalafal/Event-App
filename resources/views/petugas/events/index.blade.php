<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Pilih Event untuk Scan</h2>
            <p class="text-sm text-gray-500">Pilih event terlebih dahulu agar QR yang dipindai dicocokkan dengan event yang benar.</p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
            @include('partials.flash')

            <div class="grid gap-4 sm:grid-cols-2">
                @forelse ($events as $event)
                    <div class="flex flex-col justify-between bg-white p-6 shadow-sm sm:rounded-lg">
                        <div>
                            <div class="flex items-start justify-between gap-2">
                                <h3 class="text-base font-semibold text-gray-900">{{ $event->name }}</h3>
                                @if ($event->isToday())
                                    <span class="inline-flex rounded-full bg-green-100 px-2 py-0.5 text-xs font-medium text-green-700">Hari ini</span>
                                @endif
                            </div>
                            <p class="mt-1 text-sm text-gray-500">
                                {{ $event->event_date->translatedFormat('l, j F Y') }}
                                @if ($event->location) &middot; {{ $event->location }} @endif
                            </p>
                            <p class="mt-3 text-sm text-gray-600">
                                {{ $event->checked_in_count }} / {{ $event->guest_count }} tamu sudah check-in
                            </p>
                        </div>

                        <a href="{{ route('petugas.scan.show', $event) }}"
                           class="mt-4 inline-flex items-center justify-center rounded-md bg-gray-800 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-gray-700">
                            Buka Scanner
                        </a>
                    </div>
                @empty
                    <div class="bg-white p-6 text-sm text-gray-500 shadow-sm sm:rounded-lg">
                        Belum ada event. Hubungi admin untuk membuat event terlebih dahulu.
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
