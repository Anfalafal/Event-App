<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Tambah Tamu: {{ $event->name }}</h2>
            <p class="text-sm text-gray-500">Pilih tamu dari daftar, atau buat tamu baru sekaligus.</p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
            @include('partials.flash')

            <form method="POST" action="{{ route('admin.events.guests.store', $event) }}" class="space-y-6">
                @csrf

                <div class="bg-white p-6 shadow-sm sm:rounded-lg" x-data="{ q: '' }">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h3 class="text-base font-semibold text-gray-900">Tamu yang sudah ada</h3>
                        <x-text-input type="search" x-model="q" placeholder="Cari nama atau email..." class="w-64" />
                    </div>

                    @if ($available->isEmpty())
                        <p class="mt-4 text-sm text-gray-500">
                            Semua tamu di daftar sudah terdaftar di event ini. Buat tamu baru di bawah.
                        </p>
                    @else
                        <div class="mt-4 max-h-96 space-y-2 overflow-y-auto pe-1">
                            @foreach ($available as $guest)
                                <label class="flex items-center gap-3 rounded-md border border-gray-200 px-4 py-3 text-sm hover:bg-gray-50"
                                       x-show="q === '' || @js(mb_strtolower($guest->name.' '.$guest->email.' '.$guest->phone)) .includes(q.toLowerCase())">
                                    <input type="checkbox" name="guest_ids[]" value="{{ $guest->id }}"
                                           class="rounded border-gray-300 text-indigo-600 shadow-sm">
                                    <span class="font-medium text-gray-800">{{ $guest->name }}</span>
                                    <span class="text-gray-500">{{ $guest->email ?: 'Tanpa email' }}</span>
                                    <span class="ms-auto text-xs text-gray-400">{{ $guest->phone }}</span>
                                </label>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                    <h3 class="text-base font-semibold text-gray-900">Atau buat tamu baru</h3>
                    <p class="mt-1 text-sm text-gray-500">
                        Isi nama saja sudah cukup. Jika email sudah dipakai tamu lain, tamu yang ada akan dipakai ulang.
                    </p>

                    <div class="mt-4 grid gap-4 sm:grid-cols-3">
                        <div>
                            <x-input-label for="name" value="Nama" />
                            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name')" />
                            <x-input-error :messages="$errors->get('name')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="email" value="Email (opsional)" />
                            <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email')" />
                            <x-input-error :messages="$errors->get('email')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="phone" value="Telepon (opsional)" />
                            <x-text-input id="phone" name="phone" type="text" class="mt-1 block w-full" :value="old('phone')" />
                            <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-4">
                    <x-primary-button>Tambahkan ke Event</x-primary-button>
                    <a href="{{ route('admin.events.guests.index', $event) }}" class="text-sm text-gray-600 hover:text-gray-900">Batal</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
