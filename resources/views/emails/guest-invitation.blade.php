<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Undangan {{ $event->name }}</title>
</head>
<body style="margin:0;padding:0;background:#f3f4f6;font-family:Arial,Helvetica,sans-serif;color:#111827;">
    <div style="max-width:560px;margin:0 auto;padding:24px;">
        <div style="background:#ffffff;border-radius:8px;padding:32px;">
            <p style="margin:0 0 8px;font-size:12px;letter-spacing:1px;text-transform:uppercase;color:#6b7280;">
                Undangan
            </p>
            <h1 style="margin:0 0 16px;font-size:22px;line-height:1.3;">{{ $event->name }}</h1>

            <p style="margin:0 0 16px;font-size:15px;line-height:1.6;">
                Halo {{ $guest->name }},
            </p>

            <p style="margin:0 0 16px;font-size:15px;line-height:1.6;">
                Anda diundang untuk hadir pada acara berikut. Tunjukkan QR di bawah ini kepada petugas saat tiba di lokasi.
            </p>

            <table style="width:100%;border-collapse:collapse;margin:0 0 24px;font-size:15px;">
                <tr>
                    <td style="padding:6px 0;color:#6b7280;width:110px;">Tanggal</td>
                    <td style="padding:6px 0;">{{ $event->event_date->translatedFormat('l, j F Y') }}</td>
                </tr>
                <tr>
                    <td style="padding:6px 0;color:#6b7280;">Lokasi</td>
                    <td style="padding:6px 0;">{{ $event->location ?: 'Akan diinformasikan' }}</td>
                </tr>
            </table>

            <div style="text-align:center;padding:16px;border:1px solid #e5e7eb;border-radius:8px;">
                <img src="{{ $message->embedData(app(\App\Services\QrCodeService::class)->png($token), 'qr-'.$token.'.png', 'image/png') }}"
                     alt="QR check-in {{ $guest->name }}" width="240" height="240"
                     style="display:block;margin:0 auto;">
                <p style="margin:12px 0 0;font-size:11px;color:#9ca3af;word-break:break-all;">{{ $token }}</p>
            </div>

            <p style="margin:24px 0 0;font-size:13px;line-height:1.6;color:#6b7280;">
                Satu QR hanya berlaku untuk satu tamu pada satu event. Jika Anda merasa tidak pernah mendaftar, abaikan email ini.
            </p>
        </div>

        <p style="text-align:center;font-size:12px;color:#9ca3af;margin:16px 0 0;">
            {{ config('app.name') }}
        </p>
    </div>
</body>
</html>
