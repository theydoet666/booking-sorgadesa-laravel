import { Html5Qrcode } from 'html5-qrcode';

/**
 * Alpine component untuk halaman Scan Booking admin.
 * Memindai QR pada voucher bukti booking (berisi kode_booking),
 * atau menerima input kode manual, lalu menampilkan detail booking.
 */
window.bookingScan = (cfg) => ({
    cameraActive: false,
    cameraError: '',
    manualCode: '',
    scanning: false,
    notFound: '',
    result: null,

    /** @type {Html5Qrcode|null} */
    scanner: null,

    init() {
        this.$watch('result', (value) => {
            if (value) {
                this.$nextTick(() => window.initLucideIcons?.());
            }
        });
    },

    async startCamera() {
        this.cameraError = '';
        this.notFound = '';

        if (this.scanner === null) {
            this.scanner = new Html5Qrcode('qr-reader');
        }

        try {
            this.cameraActive = true;
            await this.scanner.start(
                { facingMode: 'environment' },
                { fps: 10, qrbox: { width: 220, height: 220 } },
                (decodedText) => this.onScanned(decodedText),
                () => {},
            );
        } catch (error) {
            this.cameraActive = false;
            this.cameraError = this.describeCameraError(error);
        }
    },

    async stopCamera() {
        if (this.scanner !== null) {
            try {
                await this.scanner.stop();
                this.scanner.clear();
            } catch {
                // Kamera sudah berhenti / tidak pernah start.
            }
        }

        this.cameraActive = false;
    },

    onScanned(text) {
        const code = String(text || '').trim();

        if (code === '') {
            return;
        }

        this.lookup(code);
    },

    submitManual() {
        this.lookup(this.manualCode);
    },

    async lookup(code) {
        const cleaned = String(code || '').trim().toUpperCase();

        if (cleaned === '') {
            return;
        }

        this.notFound = '';
        this.scanning = true;

        try {
            const url = `${cfg.lookupUrl}?code=${encodeURIComponent(cleaned)}`;
            const res = await fetch(url, {
                headers: { Accept: 'application/json' },
            });

            const data = await res.json();

            if (data.found) {
                this.result = data.booking;
                this.manualCode = '';
                await this.stopCamera();
            } else {
                this.result = null;
                this.notFound = data.message || `Kode ${cleaned} tidak ditemukan.`;
            }
        } catch {
            this.result = null;
            this.notFound = 'Gagal memeriksa kode. Periksa koneksi dan coba lagi.';
        } finally {
            this.scanning = false;
        }
    },

    async reset() {
        this.result = null;
        this.notFound = '';
        this.manualCode = '';
        this.cameraError = '';
        await this.stopCamera();
    },

    async confirmAction(form, title, text) {
        const ok = await window.SorgaAlert.confirm(title, text);
        if (ok) {
            form.submit();
        }
    },

    async copyLink(url) {
        try {
            await navigator.clipboard.writeText(url);
            window.SorgaAlert.success('Link disalin', 'Kirimkan link kuitansi ini ke pelanggan.');
        } catch {
            window.prompt('Salin link berikut:', url);
        }
    },

    formatRp(val) {
        return `Rp ${Math.round(Number(val || 0)).toLocaleString('id-ID')}`;
    },

    badgeClass(value) {
        const base = 'inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-xs font-semibold tracking-wide';

        const variants = {
            Dikonfirmasi: 'bg-smash-lime/35 text-court-green border-smash-lime/60',
            Lunas: 'bg-smash-lime/35 text-court-green border-smash-lime/60',
            Pending: 'bg-status-pending/20 text-[#9A5B0B] border-status-pending/40',
            DP: 'bg-status-pending/20 text-[#9A5B0B] border-status-pending/40',
            Dibatalkan: 'bg-status-danger/15 text-status-danger border-status-danger/30',
            'Belum Bayar': 'bg-status-danger/15 text-status-danger border-status-danger/30',
            Selesai: 'bg-rattan-gold/20 text-[#7A5423] border-rattan-gold/40',
        };

        return `${base} ${variants[value] || 'bg-status-inactive/25 text-net-charcoal border-status-inactive/50'}`;
    },

    searchUrl() {
        if (!this.result) {
            return cfg.indexUrl;
        }

        return `${cfg.indexUrl}?q=${encodeURIComponent(this.result.kode_booking)}`;
    },

    describeCameraError(error) {
        const name = String(error?.name || error?.message || '');

        if (name.includes('NotAllowedError') || name.includes('Permission')) {
            return 'Izin kamera ditolak. Izinkan akses kamera di browser, atau gunakan kode manual di bawah.';
        }

        if (name.includes('NotFoundError') || name.includes('DevicesNotFound')) {
            return 'Kamera tidak ditemukan. Gunakan kode manual di bawah.';
        }

        if (name.includes('NotReadableError')) {
            return 'Kamera sedang dipakai aplikasi lain. Tutup aplikasi lain, atau gunakan kode manual.';
        }

        return 'Tidak bisa mengaktifkan kamera. Gunakan kode manual di bawah.';
    },
});
