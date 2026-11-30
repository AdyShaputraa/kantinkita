const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

const copy = document.documentElement.lang === 'en'
    ? {
        preparing: 'Preparing Midtrans payment...',
        processing: 'Processing...',
        paid: 'Payment received. Waiting for automatic Midtrans verification.',
        pending: 'Payment is waiting to be completed.',
        failed: 'Payment failed. Try again or choose another method.',
        closed: 'Popup closed. Click Pay Now to continue.',
        unavailable: 'Midtrans payment is unavailable.',
        checking: 'Checking payment status...',
        stillWaiting: 'Payment is still waiting.',
        updated: 'Payment status updated.',
        timeout: 'Payment is still being processed by Midtrans. Use the Check status button.',
        checkFailed: 'Payment status cannot be checked yet.',
        tokenFailed: 'Failed to create a payment session.',
        snapFailed: 'Snap failed to load.',
    }
    : {
        preparing: 'Menyiapkan pembayaran Midtrans...',
        processing: 'Memproses...',
        paid: 'Pembayaran diterima. Menunggu verifikasi otomatis Midtrans.',
        pending: 'Pembayaran menunggu diselesaikan.',
        failed: 'Pembayaran gagal. Coba lagi atau pilih metode lain.',
        closed: 'Popup ditutup. Klik Bayar Sekarang untuk melanjutkan.',
        unavailable: 'Pembayaran Midtrans tidak tersedia.',
        checking: 'Memeriksa status pembayaran...',
        stillWaiting: 'Pembayaran masih menunggu.',
        updated: 'Status pembayaran diperbarui.',
        timeout: 'Pembayaran masih diproses Midtrans. Gunakan tombol Cek status.',
        checkFailed: 'Status pembayaran belum dapat diperiksa.',
        tokenFailed: 'Gagal membuat sesi pembayaran.',
        snapFailed: 'Snap gagal dimuat.',
    };

const request = (url, options = {}) => fetch(url, {
    credentials: 'same-origin',
    ...options,
    headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': csrfToken(),
        ...(options.headers ?? {}),
    },
});

const loadSnap = (src, clientKey) => new Promise((resolve, reject) => {
    if (window.snap) {
        resolve(window.snap);

        return;
    }

    const existing = document.querySelector('script[data-midtrans-snap]');

    if (existing) {
        existing.addEventListener('load', () => resolve(window.snap), { once: true });
        existing.addEventListener('error', () => reject(new Error(copy.snapFailed)), { once: true });

        return;
    }

    const script = document.createElement('script');

    script.src = src;
    script.async = true;
    script.dataset.clientKey = clientKey;
    script.dataset.midtransSnap = 'true';
    script.addEventListener('load', () => resolve(window.snap), { once: true });
    script.addEventListener('error', () => reject(new Error(copy.snapFailed)), { once: true });

    document.head.appendChild(script);
});

export default function initMidtrans() {
    const root = document.querySelector('[data-midtrans-payment]');

    if (! (root instanceof HTMLElement)) {
        return;
    }

    const payButton = root.querySelector('[data-midtrans-pay]');
    const syncButton = root.querySelector('[data-midtrans-sync]');
    const label = root.querySelector('[data-midtrans-label]');
    const message = root.querySelector('[data-midtrans-message]');
    const defaultLabel = label?.textContent ?? 'Bayar Sekarang';
    let checking = false;

    const setMessage = (text, tone = 'muted') => {
        if (! (message instanceof HTMLElement)) {
            return;
        }

        message.textContent = text;
        message.dataset.tone = tone;
    };

    const setBusy = (busy) => {
        if (payButton instanceof HTMLButtonElement) {
            payButton.disabled = busy;
        }

        if (syncButton instanceof HTMLButtonElement) {
            syncButton.disabled = busy;
        }

        if (label instanceof HTMLElement) {
            label.textContent = busy ? copy.processing : defaultLabel;
        }
    };

    const fetchToken = async () => {
        const response = await request(root.dataset.tokenUrl ?? '', { method: 'POST' });
        const data = await response.json().catch(() => ({}));

        if (! response.ok || typeof data.token !== 'string') {
            throw new Error(data.message ?? copy.tokenFailed);
        }

        return data;
    };

    const checkStatus = async (attempt = 0) => {
        if (checking) {
            return;
        }

        checking = true;

        try {
            const response = await request(root.dataset.statusUrl ?? '');
            const data = await response.json().catch(() => ({}));

            if (! response.ok) {
                setMessage(data.message ?? copy.checkFailed);

                return;
            }

            if (data.status === 'lunas' || data.status === 'dibatalkan') {
                window.location.reload();

                return;
            }

            if (attempt < 10) {
                window.setTimeout(() => checkStatus(attempt + 1), 2000);

                return;
            }

            setMessage(copy.timeout);
        } finally {
            checking = false;
        }
    };

    const openSnap = async () => {
        setBusy(true);
        setMessage(copy.preparing);

        try {
            const data = await fetchToken();
            const snap = await loadSnap(root.dataset.scriptUrl ?? '', root.dataset.clientKey ?? '');

            setBusy(false);

            snap.pay(data.token, {
                onSuccess: () => {
                    setMessage(copy.paid);
                    checkStatus();
                },
                onPending: () => {
                    setMessage(copy.pending);
                    checkStatus();
                },
                onError: () => {
                    setMessage(copy.failed);
                },
                onClose: () => {
                    setMessage(copy.closed);
                },
            });
        } catch (error) {
            setBusy(false);
            setMessage(error instanceof Error ? error.message : copy.unavailable);
        }
    };

    const syncStatus = async () => {
        setBusy(true);
        setMessage(copy.checking);

        try {
            const response = await request(root.dataset.syncUrl ?? '', { method: 'POST' });
            const data = await response.json().catch(() => ({}));

            if (! response.ok) {
                throw new Error(data.message ?? copy.checkFailed);
            }

            if (data.status === 'lunas' || data.status === 'dibatalkan') {
                window.location.reload();

                return;
            }

            setMessage(data.status === 'menunggu'
                ? copy.stillWaiting
                : (data.label ?? copy.updated));
        } catch (error) {
            setMessage(error instanceof Error ? error.message : copy.checkFailed);
        } finally {
            setBusy(false);
        }
    };

    payButton?.addEventListener('click', openSnap);
    syncButton?.addEventListener('click', syncStatus);

    if (root.dataset.autoOpen === 'true') {
        window.setTimeout(openSnap, 150);
    }
}
