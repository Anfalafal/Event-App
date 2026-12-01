<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Daftar Tamu</h2>
            <a href="{{ route('admin.guests.create') }}"
               class="inline-flex items-center rounded-md bg-gray-800 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-gray-700">
                Tamu Baru
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @include('partials.flash')

            <form method="GET" action="{{ route('admin.guests.index') }}" class="flex flex-wrap items-center gap-3">
                <x-text-input name="q" type="search" :value="$search" placeholder="Cari nama, email, atau telepon..." class="w-72" />
                <x-secondary-button>Cari</x-secondary-button>
                @if ($search !== '')
                    <a href="{{ route('admin.guests.index') }}" class="text-sm text-gray-600 hover:text-gray-900">Reset</a>
                @endif
            </form>

            <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                        <tr>
                            <th class="px-6 py-3">Nama</th>
                            <th class="px-6 py-3">Email</th>
                            <th class="px-6 py-3">Telepon</th>
                            <th class="px-6 py-3">Event</th>
                            <th class="px-6 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                        @forelse ($guests as $guest)
                            <tr>
                                <td class="px-6 py-4">
                                    <a href="{{ route('admin.guests.show', $guest) }}" class="font-medium text-gray-900 hover:underline">
                                        {{ $guest->name }}
                                    </a>
                                </td>
                                <td class="px-6 py-4 text-gray-500">{{ $guest->email ?: '-' }}</td>
                                <td class="px-6 py-4 text-gray-500">{{ $guest->phone ?: '-' }}</td>
                                <td class="px-6 py-4 text-gray-700">{{ $guest->attendances_count }}</td>
                                <td class="px-6 py-4 text-end">
                                    <div class="flex items-center justify-end gap-3">
                                        <a href="{{ route('admin.guests.show', $guest) }}" class="text-sm text-gray-600 hover:text-gray-900">Riwayat</a>
                                        <a href="{{ route('admin.guests.edit', $guest) }}" class="text-sm text-gray-600 hover:text-gray-900">Edit</a>
                                        <form method="POST" action="{{ route('admin.guests.destroy', $guest) }}"
                                              onsubmit="return confirm('Hapus tamu ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-sm text-red-600 hover:text-red-800">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-gray-500">
                                    {{ $search !== '' ? 'Tidak ada tamu yang cocok dengan pencarian.' : 'Belum ada tamu di daftar.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>
                {{ $guests->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
