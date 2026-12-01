# Undangan Tamu Event — Guest List & QR Check‑in

A small Laravel application for managing event guest lists and checking guests in by scanning a QR code from a phone camera. Every guest gets a unique invitation email with an inline QR code; staff scan that code at the door and the app records attendance in real time.

Indonesian UI, English docs.

---

## Overview

| Role | What they can do |
|---|---|
| `Admin` | Create/edit events, add guests, send invitations, regenerate QR codes, see the attendance list, create `Petugas` accounts |
| `Petugas` | Pick an event and scan QR codes (camera or manual search) to check guests in |

Public registration is disabled — accounts are created by an admin from **Admin → Users**. A guest is only allowed into an event once; a second scan returns "sudah check-in" with the original timestamp.

---

## Requirements

- **PHP ≥ 8.3** with the **GD extension** enabled (QR codes are rendered as PNG through GD, no Imagick needed). Verified here on PHP 8.5.13.
- **Composer**
- **Node.js 20+** (Vite + Tailwind)
- **SQLite** (default database; no server needed)
- Optional but recommended: **Laravel Herd**, which provides PHP, Node and Mailpit on Windows/macOS.

---

## Installation

```bash
composer install
npm install

cp .env.example .env
php artisan key:generate
php artisan migrate --seed

npm run build        # or: npm run dev (keeps Vite watching)
```

Then serve the app in one of two ways:

- **Herd** (what this project uses): the folder is linked as a site, so open <http://event-app.test>.
- **Without Herd**:

  ```bash
  php artisan serve          # http://127.0.0.1:8000
  npm run dev                # second terminal, for CSS/JS
  ```

`database/database.sqlite` is created by the migration step and is intentionally **not** committed, so a fresh clone starts with an empty database.

---

## Demo accounts

After `php artisan migrate --seed`:

| Email | Password | Role |
|---|---|---|
| `admin@example.test` | `password` | Admin |
| `petugas@example.test` | `password` | Petugas |

Create additional `Petugas` accounts from **Admin → Users**. Do not re-run `migrate --seed` on a database you want to keep — it will try to insert the same emails again.

---

## Mailpit (default mail setup)

Herd runs **Mailpit** for you, and `.env.example` already points at it:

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
- Web UI (where the mail actually appears): <http://127.0.0.1:8025>

Nothing is sent to a real inbox in this mode. Open the Mailpit UI to read the invitation email and see the QR code — the image is embedded inline through a CID attachment, so it shows up in the message body rather than as an external link.

If you are not using Herd, run Mailpit yourself (for example `mailpit` from its release binary) and keep the same host/port.

---

## Queue worker (required for invitations)

Invitations are sent through a queued job (`App\Jobs\SendGuestInvitation`), and `QUEUE_CONNECTION=database`. **No email leaves the app until a worker is running.** Start one in a second terminal:

```bash
php artisan queue:work
```

Important habits:

- **Restart the worker after changing `.env` or any PHP code**: `php artisan queue:restart`. A long-running `queue:work` process keeps the old code in memory; a stale worker is what previously produced emails with a black/empty QR code.
- If the worker dies, invitations silently pile up in the `jobs` table. Check with `php artisan queue:monitor` or by inspecting `jobs` / `failed_jobs`.
- Worker output can be logged for debugging:

  ```bash
  php artisan queue:work --tries=3 >> storage/logs/queue-worker.log 2>&1
  ```

  (`*.log` is git-ignored.)

After a successful send the guest's `email_sent_at` column is stamped, and the invitation button shows the last send time.

---

## Public URL with Expose (phone camera testing)

A phone camera needs a **secure context (HTTPS)**, so `http://event-app.test` and `http://127.0.0.1:8000` are not enough to test scanning from a phone. Create a temporary public HTTPS URL:

```bash
cd C:\Users\ASUS\Herd\event-app
herd share
```

The URL is printed as `https://<random>.sharedwithexpose.com`. You can also read it from the tunnel API:

```bash
curl -s http://127.0.0.1:4040/api/tunnels
```

Notes and gotchas:

- **`trustProxies(at: '*')` in `bootstrap/app.php` is mandatory.** Without it, Laravel generates `http://` URLs behind the tunnel, form actions become mixed content, and the browser blocks the login/scan POST.
- The URL **changes every session**, so don't bookmark it or put it in the README.
- Free Expose sessions have a cooldown: after a session ends you may see `You've used your free session for now. Please wait 15 minutes before reconnecting`. Wait it out (no re-login needed; the token is cached) or upgrade.
- The tunnel points at your local Herd site, so keep the queue worker running if you also want to send mail while testing.
- Stop the tunnel with `Ctrl+C`; nothing in the repo depends on it.

---

## Sending real email through Gmail SMTP (optional)

Useful for a demo where the invitation must land in a real inbox. Gmail requires an **App Password**, which in turn requires 2‑step verification on the Google account.

1. Google Account → Security → 2‑Step Verification (enable it) → **App passwords** → create one for "Mail".
2. Edit `.env` (never commit it):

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

   Port `587` with `MAIL_SCHEME=null` means Laravel picks STARTTLS. (Use `465` with `MAIL_SCHEME=smtps` only if you must use implicit TLS.)

3. Restart the worker so it picks up the new credentials: `php artisan queue:restart`.
4. Quick check without touching the queue:

   ```bash
   php artisan tinker
   >>> Mail::raw('SMTP test', fn ($m) => $m->to('you@gmail.com')->subject('SMTP test'));
   ```

5. Send a real invitation from **Admin → Event → Guests → Kirim undangan**.
6. **Revoke the App Password afterwards** (Google Account → Security → App passwords), then restore your Mailpit block. A backup of the previous Mailpit `.env` may exist locally as `.env.mailpit.bak`; it is git-ignored and disposable once you are back on Mailpit.

`.env` is ignored by `.gitignore` (`.env*` with `!.env.example`). If credentials ever end up in a commit, rotate the password — removing it from a later commit does not remove it from history.

---

## Scanning with a phone

1. Log in as a petugas: `petugas@example.test` / `password`.
2. Open **Petugas → Events**, pick the event of the day (events dated today are marked accordingly).
3. Tap **Mulai scan** and allow the camera permission. The camera only works over HTTPS — on a phone, that means the Expose URL.
4. Point at the QR code from the guest's invitation email (or the QR shown on the guest's admin page):

   | Result | Meaning |
   |---|---|
   | Green — "Check-in berhasil" | Guest checked in just now |
   | Amber — "Sudah check-in" | Already checked in, with the previous timestamp |
   | Red — "QR tidak dikenali" | Token unknown / from another event |

5. If the camera is unavailable or the code is damaged, use the **manual search** field (name or code) on the same screen and check the guest in from the list.

Duplicate scans of the same token are debounced for a few seconds so one QR does not produce repeated POSTs.

---

## Tests

```bash
php artisan test
```

The suite covers authentication/roles, event and guest CRUD, QR generation, invitation dispatch, and the scan/check-in endpoint (currently 35 tests / 89 assertions). Tests run against an in-memory SQLite database with the `array` mailer and `sync` queue (see `phpunit.xml`), so they do not touch your local database or send mail.

---

## Project layout

```
app/
  Enums/Role.php                      admin | petugas
  Http/Controllers/Admin/             events, guests, invitations, users
  Http/Controllers/Petugas/ScanController.php   scan page, check-in POST, search
  Http/Middleware/EnsureRole.php      registered as the `role` middleware
  Jobs/SendGuestInvitation.php        queued send, stamps email_sent_at
  Mail/GuestInvitation.php            invitation mailable
  Models/                             User, Event, Guest, Attendance (pivot)
  Services/QrCodeService.php          QR matrix → PNG via GD
resources/
  js/scan.js                          html5-qrcode camera flow
  views/admin/…, views/petugas/…      UI
  views/emails/guest-invitation.blade.php   inline CID QR
routes/web.php                        all app routes
database/migrations|seeders           schema + demo accounts
```

## Secrets — what must never be committed

| Path | Why |
|---|---|
| `.env`, `.env.*` (except `.env.example`) | APP_KEY, SMTP/app passwords, DB credentials |
| `database/database.sqlite` | real users (hashed passwords), guests, attendance |
| `storage/logs/*.log` | may contain stack traces and email content |
| `vendor/`, `node_modules/` | dependencies — restore with `composer install` / `npm install` |
| `public/build/` | compiled assets — restore with `npm run build` |
| `bootstrap/cache/*.php`, `storage/framework/*` | caches and compiled views |

These are all covered by `.gitignore` / `database/.gitignore`. Before committing anything sensitive, sanity check with:

```bash
git status --short
git ls-files | grep -Ei '\.env|\.sqlite|\.log$'
```
