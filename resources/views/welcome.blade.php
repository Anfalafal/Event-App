<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ config('app.name') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-gray-100 font-sans antialiased">
        <div class="mx-auto flex min-h-screen max-w-3xl flex-col items-center justify-center px-6 text-center">
            <h1 class="text-3xl font-semibold text-gray-900">{{ config('app.name') }}</h1>
            <p class="mt-3 max-w-xl text-gray-600">
                Kelola daftar tamu per event, kirim undangan berisi QR code, lalu lakukan check-in di lokasi acara
                dengan kamera ponsel.
            </p>

            <div class="mt-8 flex items-center gap-3">
                @auth
                    <a href="{{ route('dashboard') }}"
                       class="inline-flex items-center rounded-md bg-gray-800 px-5 py-3 text-xs font-semibold uppercase tracking-widest text-white hover:bg-gray-700">
                        Buka Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}"
                       class="inline-flex items-center rounded-md bg-gray-800 px-5 py-3 text-xs font-semibold uppercase tracking-widest text-white hover:bg-gray-700">
                        Masuk
                    </a>
                @endauth
            </div>

            <p class="mt-10 text-xs text-gray-400">
                Akun dibuat oleh admin. Tidak ada pendaftaran publik.
            </p>
        </div>
    </body>
</html>
