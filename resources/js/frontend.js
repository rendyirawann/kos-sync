/**
 * JavaScript halaman publik Kos Sync.
 *
 * Sengaja tidak memuat Echo/Reverb: pengunjung publik tidak butuh websocket,
 * dan koneksi yang gagal akan memunculkan error di console.
 */
import Alpine from 'alpinejs';

const rupiah = (value) => 'Rp' + Math.round(Number(value) || 0).toLocaleString('id-ID');

/**
 * Form pengajuan sewa: ringkasan biaya mengikuti kamar & durasi yang dipilih.
 *
 * @param {{ rooms: Record<string, {price:number, deposit:number, label:string}>, roomId: string|null, duration: number, scheme: string }} config
 */
Alpine.data('bookingForm', (config) => ({
    rooms: config.rooms,
    roomId: config.roomId ? String(config.roomId) : '',
    duration: Number(config.duration) || 1,
    scheme: config.scheme,
    submitting: false,

    get room() {
        return this.rooms[this.roomId] ?? null;
    },
    get monthly() {
        return this.room ? this.room.price : 0;
    },
    get deposit() {
        return this.room ? this.room.deposit : 0;
    },
    get contract() {
        return this.monthly * this.duration + this.deposit;
    },
    get dueNow() {
        return this.monthly * (this.scheme === 'full' ? this.duration : 1) + this.deposit;
    },
    rupiah,
}));

/** Galeri foto sederhana dengan tombol sebelumnya/berikutnya. */
Alpine.data('gallery', (count) => ({
    index: 0,
    count,
    next() {
        this.index = (this.index + 1) % this.count;
    },
    prev() {
        this.index = (this.index - 1 + this.count) % this.count;
    },
}));

/** Format input nominal "1500000" → "1.500.000" saat diketik. */
Alpine.data('moneyInput', (initial = '') => ({
    display: initial ? Number(String(initial).replace(/\D/g, '')).toLocaleString('id-ID') : '',
    format(event) {
        const digits = event.target.value.replace(/\D/g, '');
        this.display = digits ? Number(digits).toLocaleString('id-ID') : '';
    },
}));

window.Alpine = Alpine;
Alpine.start();
