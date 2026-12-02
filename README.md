# Undangan Tamu Event — Daftar Tamu & Check‑in QR

Aplikasi Laravel kecil untuk mengelola daftar tamu event dan melakukan check‑in tamu dengan memindai kode QR lewat kamera ponsel. Setiap tamu mendapat email undangan unik dengan kode QR di dalamnya; petugas memindai kode itu di pintu masuk dan aplikasi mencatat kehadiran secara real time.

UI dan dokumentasi berbahasa Indonesia.

---

## Ringkasan

| Peran | Yang bisa dilakukan |
|---|---|
| `Admin` | Membuat/mengedit event, menambah tamu, mengirim undangan, membuat ulang kode QR, melihat daftar kehadiran, membuat akun `Petugas` |
| `Petugas` | Memilih event dan memindai kode QR (kamera atau pencarian manual) untuk check‑in tamu |

Pendaftaran publik dinonaktifkan — akun dibuat oleh admin lewat **Admin → Users**. Seorang tamu hanya boleh masuk ke sebuah event satu kali; pemindaian kedua menampilkan "sudah check-in" beserta waktu check‑in yang pertama.

---

## Kebutuhan

- **PHP ≥ 8.3** dengan ekstensi **GD** aktif (kode QR dirender sebagai PNG lewat GD, tidak perlu Imagick). Sudah diverifikasi di PHP 8.5.13.
- **Composer**
- **Node.js 20+** (Vite + Tailwind)
- **SQLite** (database bawaan; tidak perlu server)
- Opsional tapi disarankan: **Laravel Herd**, yang menyediakan PHP, Node, dan Mailpit di Windows/macOS.

---

## Instalasi

Clone repositori lalu masuk ke foldernya:

```bash
git clone https://github.com/Anfalafal/Event-App.git
cd Event-App
```

Selanjutnya jalankan semua perintah di bawah ini dari dalam folder proyek:

```bash
composer install
npm install

cp .env.example .env
php artisan key:generate
php artisan migrate --seed

npm run build        # atau: npm run dev (Vite terus memantau perubahan)
```

Lalu jalankan aplikasi dengan salah satu cara:

- **Herd** (yang dipakai proyek ini): folder ditautkan sebagai site, jadi buka <http://event-app.test>.
- **Tanpa Herd**:

  ```bash
  php artisan serve          # http://127.0.0.1:8000
  npm run dev                # terminal kedua, untuk CSS/JS
  ```

`database/database.sqlite` sengaja **tidak** di-commit, jadi hasil clone baru dimulai dengan database kosong. Langkah migrasi akan membuat file itu setelah Anda menjawab `yes` pada pertanyaan `Would you like to create it?`; jika migrasi dijalankan non-interaktif (misalnya dengan `--no-interaction`), buat filenya lebih dulu:

```bash
touch database/database.sqlite
```

---

## Akun demo

Setelah `php artisan migrate --seed`:

| Email | Kata sandi | Peran |
|---|---|---|
| `admin@example.test` | `password` | Admin |
| `petugas@example.test` | `password` | Petugas |

Seeder hanya membuat dua akun di atas — belum ada event maupun tamu. Setelah login sebagai admin, buat event pertama di **Admin → Events**, tambahkan tamu di dalamnya, lalu kirim undangan.

Buat akun `Petugas` tambahan dari **Admin → Users**. Jangan jalankan ulang `migrate --seed` pada database yang ingin dipertahankan — perintah itu akan mencoba memasukkan email yang sama lagi.

---

## Mailpit (pengaturan email bawaan)

Herd menjalankan **Mailpit** untuk Anda, dan `.env.example` sudah mengarah ke sana:

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=null
MAIL_HOST=127.0.0.1
MAIL_PORT=2525
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_FROM_ADDRESS="hello@example.com"
MAIL_FROM_NAME="${APP_NAME}"
```

- SMTP: `127.0.0.1:2525`
- UI web (tempat email muncul): <http://127.0.0.1:8025>

Pada mode ini tidak ada email yang dikirim ke kotak masuk sungguhan. Buka UI Mailpit untuk membaca email undangan dan melihat kode QR — gambarnya disematkan inline lewat lampiran CID, jadi tampil di badan pesan, bukan sebagai tautan eksternal.

Jika tidak memakai Herd, jalankan Mailpit sendiri (misalnya `mailpit` dari binary rilisnya) dan gunakan host/port yang sama.

---

## Queue worker (wajib untuk undangan)

Undangan dikirim lewat job antrean (`App\Jobs\SendGuestInvitation`), dan `QUEUE_CONNECTION=database`. **Tidak ada email yang keluar dari aplikasi sampai worker berjalan.** Jalankan worker di terminal kedua:

```bash
php artisan queue:work
```

Kebiasaan penting:

- **Restart worker setelah mengubah `.env` atau kode PHP apa pun**: `php artisan queue:restart`. Proses `queue:work` yang berjalan lama menyimpan kode lama di memori; worker yang usang inilah yang sebelumnya menghasilkan email dengan kode QR hitam/kosong.
- Jika worker mati, undangan menumpuk diam-diam di tabel `jobs`. Periksa dengan `php artisan queue:monitor default --max=1000` atau lihat tabel `jobs` / `failed_jobs`.
- Output worker bisa dicatat ke log untuk debugging:

  ```bash
  php artisan queue:work --tries=3 >> storage/logs/queue-worker.log 2>&1
  ```

  (`*.log` diabaikan oleh Git.)

Setelah pengiriman berhasil, kolom `email_sent_at` milik tamu diisi, dan tombol undangan menampilkan waktu pengiriman terakhir.

---

## URL publik dengan Expose (uji kamera ponsel)

Kamera ponsel membutuhkan **secure context (HTTPS)**, jadi `http://event-app.test` dan `http://127.0.0.1:8000` tidak cukup untuk menguji pemindaian dari ponsel. Buat URL HTTPS publik sementara:

```bash
herd share
```

Jalankan perintah itu dari dalam folder proyek hasil clone.

URL ditampilkan dalam bentuk `https://<acak>.sharedwithexpose.com`. Anda juga bisa membacanya dari API tunnel:

```bash
curl -s http://127.0.0.1:4040/api/tunnels
```

Catatan dan hal yang perlu diwaspadai:

- **`trustProxies(at: '*')` di `bootstrap/app.php` wajib ada.** Tanpanya, Laravel menghasilkan URL `http://` di belakang tunnel, aksi form menjadi mixed content, dan browser memblokir POST login/scan.
- URL **berubah di setiap sesi**, jadi jangan di-bookmark atau ditulis di README.
- Sesi Expose gratis memiliki jeda: setelah sesi berakhir Anda mungkin melihat `You've used your free session for now. Please wait 15 minutes before reconnecting`. Tunggu saja (tidak perlu login ulang; token tersimpan) atau upgrade.
- Tunnel mengarah ke site Herd lokal Anda, jadi biarkan queue worker tetap berjalan jika ingin mengirim email saat menguji.
- Hentikan tunnel dengan `Ctrl+C`; tidak ada bagian repo yang bergantung padanya.

---

## Mengirim email sungguhan lewat Gmail SMTP (opsional)

Berguna untuk demo yang mengharuskan undangan masuk ke kotak masuk sungguhan. Gmail memerlukan **App Password**, yang mensyaratkan verifikasi 2 langkah aktif di akun Google.

1. Akun Google → Keamanan → Verifikasi 2 Langkah (aktifkan) → **Sandi aplikasi** → buat satu untuk "Mail".
2. Edit `.env` (jangan pernah di-commit):

   ```dotenv
   MAIL_MAILER=smtp
   MAIL_HOST=smtp.gmail.com
   MAIL_PORT=587
   MAIL_SCHEME=null
   MAIL_USERNAME="you@gmail.com"
   MAIL_PASSWORD="the-16-character-app-password"
   MAIL_FROM_ADDRESS="you@gmail.com"
   MAIL_FROM_NAME="${APP_NAME}"
   ```

   Port `587` dengan `MAIL_SCHEME=null` berarti Laravel memakai STARTTLS. (Gunakan `465` dengan `MAIL_SCHEME=smtps` hanya jika harus memakai implicit TLS.)

3. Restart worker agar memakai kredensial baru: `php artisan queue:restart`.
4. Cek cepat tanpa melibatkan antrean:

   ```bash
   php artisan tinker
   >>> Mail::raw('SMTP test', fn ($m) => $m->to('you@gmail.com')->subject('SMTP test'));
   ```

5. Kirim undangan sungguhan dari **Admin → Event → Guests → Kirim undangan**.
6. **Cabut App Password setelahnya** (Akun Google → Keamanan → Sandi aplikasi), lalu kembalikan blok Mailpit Anda. Cadangan `.env` Mailpit sebelumnya mungkin ada secara lokal sebagai `.env.mailpit.bak`; file itu diabaikan Git dan boleh dihapus setelah Anda kembali ke Mailpit.

`.env` diabaikan oleh `.gitignore` (`.env*` dengan `!.env.example`). Jika kredensial sempat masuk ke sebuah commit, ganti kata sandinya — menghapusnya di commit berikutnya tidak menghapusnya dari riwayat.

---

## Memindai dengan ponsel

1. Login sebagai petugas: `petugas@example.test` / `password`.
2. Buka **Petugas → Events**, pilih event hari itu (event bertanggal hari ini diberi penanda).
3. Ketuk **Mulai scan** dan izinkan akses kamera. Kamera hanya berfungsi lewat HTTPS — di ponsel, artinya memakai URL Expose.
4. Arahkan ke kode QR dari email undangan tamu (atau QR yang tampil di halaman admin tamu tersebut):

   | Hasil | Arti |
   |---|---|
   | Hijau — "Check-in berhasil" | Tamu baru saja check‑in |
   | Kuning — "Sudah check-in" | Sudah check‑in sebelumnya, beserta waktunya |
   | Merah — "QR tidak dikenali" | Token tidak dikenal / berasal dari event lain |

5. Jika kamera tidak tersedia atau kode rusak, gunakan kolom **pencarian manual** (nama atau kode) di layar yang sama lalu check‑in tamu dari daftar.

Pemindaian berulang pada token yang sama diredam selama beberapa detik agar satu QR tidak menghasilkan POST berulang.

---

## Pengujian

```bash
php artisan test
```

Rangkaian tes mencakup autentikasi/peran, CRUD event dan tamu, pembuatan QR, pengiriman undangan, dan endpoint scan/check‑in (saat ini 35 tes / 89 assertion). Tes berjalan pada database SQLite in-memory dengan mailer `array` dan queue `sync` (lihat `phpunit.xml`), sehingga tidak menyentuh database lokal Anda dan tidak mengirim email.

---

## Struktur proyek

```
app/
  Enums/Role.php                      admin | petugas
  Http/Controllers/Admin/             event, tamu, undangan, user
  Http/Controllers/Petugas/ScanController.php   halaman scan, POST check-in, pencarian
  Http/Middleware/EnsureRole.php      terdaftar sebagai middleware `role`
  Jobs/SendGuestInvitation.php        pengiriman terantre, mengisi email_sent_at
  Mail/GuestInvitation.php            mailable undangan
  Models/                             User, Event, Guest, Attendance (pivot)
  Services/QrCodeService.php          matriks QR → PNG lewat GD
resources/
  js/scan.js                          alur kamera html5-qrcode
  views/admin/…, views/petugas/…      UI
  views/emails/guest-invitation.blade.php   QR inline CID
routes/web.php                        semua rute aplikasi
database/migrations|seeders           skema + akun demo
```
