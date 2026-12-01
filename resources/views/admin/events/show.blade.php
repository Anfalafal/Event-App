<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $event->name }}</h2>
                <p class="text-sm text-gray-500">
                    {{ $event->event_date->translatedFormat('l, j F Y') }}
                    @if ($event->location) &middot; {{ $event->location }} @endif
                </p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.events.guests.index', $event) }}"
                   class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 hover:bg-gray-50">
                    Daftar Tamu
                </a>
                <a href="{{ route('petugas.scan.show', $event) }}"
                   class="inline-flex items-center rounded-md bg-gray-800 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-gray-700">
                    Halaman Scan
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @include('partials.flash')

            <div class="grid gap-4 sm:grid-cols-3">
                <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                    <p class="text-sm text-gray-500">Total tamu</p>
                    <p class="text-3xl font-semibold text-gray-900">{{ $total }}</p>
                </div>
                <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                    <p class="text-sm text-gray-500">Sudah check-in</p>
                    <p class="text-3xl font-semibold text-green-600">{{ $checkedIn }}</p>
                </div>
                <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                    <p class="text-sm text-gray-500">Belum hadir</p>
                    <p class="text-3xl font-semibold text-gray-900">{{ $remaining }}</p>
                </div>
            </div>

            <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                <div class="flex items-center justify-between text-sm text-gray-600">
                    <span>Kehadiran</span>
                    <span>{{ $total > 0 ? round($checkedIn / $total * 100) : 0 }}%</span>
                </div>
                <div class="mt-2 h-3 w-full overflow-hidden rounded-full bg-gray-100">
                    <div class="h-3 rounded-full bg-green-500"
                         style="width: {{ $total > 0 ? round($checkedIn / $total * 100) : 0 }}%"></div>
                </div>
            </div>

            <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                <h3 class="text-base font-semibold text-gray-900">Kirim undangan email</h3>
                <p class="mt-1 text-sm text-gray-500">
                    Email hanya dikirim ke tamu yang punya alamat email. Tamu tanpa email akan dilewati.
                    Pastikan queue worker berjalan (<code class="rounded bg-gray-100 px-1">php artisan queue:work</code>).
                </p>

                <form method="POST" action="{{ route('admin.events.invitations.store', $event) }}" class="mt-4 flex flex-wrap items-end gap-3">
                    @csrf
                    <div>
                        <x-input-label for="mode" value="Kirim ke" />
                        <select id="mode" name="mode" class="mt-1 rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="unsent">Tamu yang belum pernah dikirimi</option>
                            <option value="all">Semua tamu</option>
                        </select>
                    </div>
                    <x-primary-button>Kirim Undangan</x-primary-button>
                    <a href="{{ route('admin.events.guests.index', $event) }}" class="text-sm text-gray-600 hover:text-gray-900">
                        Kirim hanya ke tamu tertentu &rarr;
                    </a>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
