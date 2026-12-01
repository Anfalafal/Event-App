import { Html5Qrcode } from 'html5-qrcode';

const root = document.getElementById('scan-app');

if (root) {
    const endpoint = root.dataset.endpoint;
    const searchEndpoint = root.dataset.searchEndpoint;
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

    const statusBox = document.getElementById('scan-status');
    const startBtn = document.getElementById('scan-start');
    const stopBtn = document.getElementById('scan-stop');
    const help = document.getElementById('camera-help');
    const manualForm = document.getElementById('manual-form');
    const manualInput = document.getElementById('manual-token');
    const searchInput = document.getElementById('guest-search');
    const results = document.getElementById('guest-results');

    let scanner = null;
    let running = false;
    let busy = false;
    let lastToken = null;
    let lastAt = 0;
    let searchTimer = null;

    const styles = {
        pending: 'rounded-lg border border-gray-200 bg-gray-50 px-4 py-4 text-sm font-medium text-gray-700',
        valid: 'rounded-lg bg-green-600 px-4 py-4 text-sm font-medium text-white',
        already: 'rounded-lg bg-amber-500 px-4 py-4 text-sm font-medium text-white',
        wrong_event: 'rounded-lg bg-red-600 px-4 py-4 text-sm font-medium text-white',
        invalid: 'rounded-lg bg-red-600 px-4 py-4 text-sm font-medium text-white',
        date_warning: 'rounded-lg border border-amber-300 bg-amber-50 px-4 py-4 text-sm font-medium text-amber-900',
        failed: 'rounded-lg border border-red-300 bg-red-50 px-4 py-4 text-sm font-medium text-red-800',
    };

    function show(status, message, extra = {}) {
        statusBox.className = styles[status] ?? styles.failed;
        statusBox.innerHTML = '';

        const text = document.createElement('p');
        text.textContent = message;
        statusBox.appendChild(text);

        if (status === 'date_warning' && extra.token) {
            const confirmBtn = document.createElement('button');
            confirmBtn.type = 'button';
            confirmBtn.textContent = 'Tetap check-in';
            confirmBtn.className =
                'mt-3 inline-flex items-center rounded-md bg-amber-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-amber-700';
            confirmBtn.addEventListener('click', () => checkIn(extra.token, true));
            statusBox.appendChild(confirmBtn);
        }

        statusBox.classList.remove('hidden');
    }

    async function checkIn(rawToken, confirmOutsideDate = false) {
        const token = (rawToken ?? '').trim();

        if (token === '' || busy) {
            return;
        }

        const now = Date.now();

        // One QR held in front of the camera should not fire ten requests.
        if (!confirmOutsideDate && token === lastToken && now - lastAt < 5000) {
            return;
        }

        lastToken = token;
        lastAt = now;
        busy = true;
        show('pending', 'Memeriksa QR...');

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({ token, confirm_outside_date: confirmOutsideDate }),
            });

            if (response.status === 419 || response.status === 401) {
                show('failed', 'Sesi berakhir. Muat ulang halaman lalu login kembali.');
                return;
            }

            if (response.status === 422) {
                const payload = await response.json().catch(() => ({}));
                show('failed', payload.errors?.token?.[0] ?? 'Token tidak valid.');
                return;
            }

            if (!response.ok) {
                show('failed', 'Gagal memproses (' + response.status + '). Coba lagi.');
                return;
            }

            const data = await response.json();

            show(data.status ?? 'failed', data.message ?? 'Gagal memproses. Coba lagi.', data);

            if (data.status === 'valid' || data.status === 'already') {
                manualInput.value = '';
            }
        } catch (error) {
            // Never pretend success: a dropped request is a retry, not a check-in.
            show('failed', 'Gagal terhubung ke server. Periksa koneksi lalu coba lagi.');
        } finally {
            busy = false;
        }
    }

    startBtn.addEventListener('click', async () => {
        if (running) {
            return;
        }

        if (!window.isSecureContext) {
            help.textContent = 'Kamera diblokir karena halaman ini bukan HTTPS. Buka lewat tautan herd share di HP.';
            help.className = 'mt-3 text-xs font-medium text-red-600';
            return;
        }

        try {
            scanner = scanner ?? new Html5Qrcode('reader');

            await scanner.start(
                { facingMode: 'environment' },
                { fps: 10, qrbox: { width: 240, height: 240 } },
                (decodedText) => checkIn(decodedText),
                () => {}
            );

            running = true;
            help.textContent = 'Arahkan kamera ke QR tamu.';
            help.className = 'mt-3 text-xs text-gray-500';
        } catch (error) {
            running = false;
            const name = String(error?.name ?? error ?? '');

            if (name.includes('NotAllowed') || name.includes('Security')) {
                help.textContent = 'Izin kamera ditolak. Aktifkan izin kamera di browser, lalu muat ulang halaman.';
            } else if (name.includes('NotFound') || name.includes('Overconstrained') || name.includes('NotReadable')) {
                help.textContent = 'Kamera tidak tersedia di perangkat ini. Gunakan input token manual di bawah.';
            } else {
                help.textContent = 'Kamera gagal dimulai. Gunakan input token manual di bawah.';
            }

            help.className = 'mt-3 text-xs font-medium text-red-600';
        }
    });

    stopBtn.addEventListener('click', async () => {
        if (!scanner || !running) {
            return;
        }

        try {
            await scanner.stop();
            scanner.clear();
        } catch (error) {
            // Stopping a camera that is already gone is not an error worth showing.
        }

        running = false;
        help.textContent = 'Kamera dihentikan.';
        help.className = 'mt-3 text-xs text-gray-500';
    });

    manualForm.addEventListener('submit', (event) => {
        event.preventDefault();
        checkIn(manualInput.value);
    });

    function renderResults(guests) {
        results.innerHTML = '';

        if (guests.length === 0) {
            results.innerHTML = '<p class="py-2 text-sm text-gray-500">Tamu tidak ditemukan.</p>';
            return;
        }

        guests.forEach((guest) => {
            const row = document.createElement('div');
            row.className = 'flex items-center justify-between gap-3 border-b border-gray-100 py-3';

            const info = document.createElement('div');
            info.className = 'text-sm';

            const name = document.createElement('span');
            name.className = 'font-medium text-gray-800';
            name.textContent = guest.name;
            info.appendChild(name);

            const state = document.createElement('span');
            state.className = 'ms-2 text-xs ' + (guest.checked_in ? 'text-amber-600' : 'text-gray-400');
            state.textContent = guest.checked_in
                ? 'sudah check-in ' + (guest.checked_in_at ?? '')
                : 'belum check-in';
            info.appendChild(state);

            const action = document.createElement('button');
            action.type = 'button';
            action.textContent = 'Check-in';
            action.className =
                'rounded-md bg-gray-800 px-3 py-1.5 text-xs font-semibold uppercase tracking-widest text-white hover:bg-gray-700';
            action.addEventListener('click', () => checkIn(guest.token));

            row.append(info, action);
            results.appendChild(row);
        });
    }

    searchInput.addEventListener('input', () => {
        clearTimeout(searchTimer);

        const term = searchInput.value.trim();

        searchTimer = setTimeout(async () => {
            if (term.length < 2) {
                results.innerHTML = '';
                return;
            }

            try {
                const response = await fetch(searchEndpoint + '?q=' + encodeURIComponent(term), {
                    headers: { Accept: 'application/json' },
                });

                if (!response.ok) {
                    results.innerHTML = '<p class="py-2 text-sm text-red-600">Gagal mencari tamu. Coba lagi.</p>';
                    return;
                }

                const data = await response.json();
                renderResults(data.guests ?? []);
            } catch (error) {
                results.innerHTML = '<p class="py-2 text-sm text-red-600">Gagal mencari tamu. Coba lagi.</p>';
            }
        }, 300);
    });
}
