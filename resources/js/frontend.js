/**
 * JavaScript halaman publik & panel Kelola Kos.
 *
 * Sengaja tidak memuat Echo/Reverb: koneksi websocket yang gagal akan
 * memunculkan error di console. Ikon Lucide diimpor satu per satu agar
 * bundle tetap kecil (bukan CDN @latest).
 */
import Alpine from 'alpinejs';
import {
    createIcons,
    AlertCircle,
    ArrowLeft,
    ArrowRight,
    Banknote,
    BedDouble,
    Bell,
    BellRing,
    Building2,
    CalendarCheck,
    CalendarClock,
    Check,
    CheckCheck,
    CheckCircle2,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    CircleDollarSign,
    ClipboardList,
    Clock,
    Copy,
    DoorOpen,
    ExternalLink,
    Eye,
    FileText,
    Heart,
    HeartOff,
    Home,
    ImagePlus,
    Images,
    Inbox,
    KeyRound,
    LayoutDashboard,
    ListChecks,
    LogIn,
    LogOut,
    Mail,
    MapPin,
    Menu,
    MessageCircle,
    Pencil,
    PieChart,
    Plus,
    Receipt,
    RotateCcw,
    Ruler,
    Search,
    SearchX,
    Send,
    Settings,
    ShieldCheck,
    SlidersHorizontal,
    Sparkles,
    Star,
    Tags,
    Trash2,
    TrendingUp,
    Upload,
    User,
    Users,
    Wallet,
    Wrench,
    X,
    XCircle,
} from 'lucide';

const ICONS = {
    AlertCircle,
    ArrowLeft,
    ArrowRight,
    Banknote,
    BedDouble,
    Bell,
    BellRing,
    Building2,
    CalendarCheck,
    CalendarClock,
    Check,
    CheckCheck,
    CheckCircle2,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    CircleDollarSign,
    ClipboardList,
    Clock,
    Copy,
    DoorOpen,
    ExternalLink,
    Eye,
    FileText,
    Heart,
    HeartOff,
    Home,
    ImagePlus,
    Images,
    Inbox,
    KeyRound,
    LayoutDashboard,
    ListChecks,
    LogIn,
    LogOut,
    Mail,
    MapPin,
    Menu,
    MessageCircle,
    Pencil,
    PieChart,
    Plus,
    Receipt,
    RotateCcw,
    Ruler,
    Search,
    SearchX,
    Send,
    Settings,
    ShieldCheck,
    SlidersHorizontal,
    Sparkles,
    Star,
    Tags,
    Trash2,
    TrendingUp,
    Upload,
    User,
    Users,
    Wallet,
    Wrench,
    X,
    XCircle,
};

const renderIcons = () => createIcons({ icons: ICONS, attrs: { 'aria-hidden': 'true' } });
window.renderIcons = renderIcons;

const rupiah = (value) => 'Rp ' + Math.round(Number(value) || 0).toLocaleString('id-ID');

/** Akses localStorage yang aman (private mode / storage diblokir). */
const storage = {
    get(key, fallback) {
        try {
            const raw = window.localStorage.getItem(key);
            return raw ? JSON.parse(raw) : fallback;
        } catch {
            return fallback;
        }
    },
    set(key, value) {
        try {
            window.localStorage.setItem(key, JSON.stringify(value));
        } catch {
            /* abaikan: fitur favorit hanya kenyamanan */
        }
    },
};

document.addEventListener('alpine:init', () => {
    /** Notifikasi kecil di pojok kanan bawah. */
    Alpine.store('toast', {
        items: [],
        show(message, type = 'success') {
            const id = Date.now() + Math.random();
            this.items.push({ id, message, type });
            setTimeout(() => this.dismiss(id), 3800);
        },
        dismiss(id) {
            this.items = this.items.filter((t) => t.id !== id);
        },
    });

    /** Kos tersimpan (favorit) — disimpan di browser pengunjung saja. */
    Alpine.store('favorites', {
        items: storage.get('kossync:favorites', []),
        open: false,
        has(slug) {
            return this.items.some((i) => i.slug === slug);
        },
        toggle(item) {
            if (this.has(item.slug)) {
                this.items = this.items.filter((i) => i.slug !== item.slug);
                Alpine.store('toast').show(`"${item.name}" dihapus dari favorit.`, 'info');
            } else {
                this.items = [...this.items, item];
                Alpine.store('toast').show(`"${item.name}" disimpan ke favorit!`);
            }
            storage.set('kossync:favorites', this.items);
            Alpine.nextTick(renderIcons);
        },
        get count() {
            return this.items.length;
        },
    });
});

/**
 * Pencarian & filter daftar kos di beranda (sisi klien, data dari server).
 *
 * @param {{ total: number }} config
 */
Alpine.data('kosSearch', (config) => ({
    q: '',
    type: 'all',
    price: 'all',
    chip: 'all',
    visible: config.total,

    get filtered() {
        return this.q !== '' || this.type !== 'all' || this.price !== 'all' || this.chip !== 'all';
    },
    matches(el) {
        const d = el.dataset;
        const q = this.q.trim().toLowerCase();
        const min = Number(d.price);
        const priceOk =
            this.price === 'all' ||
            (this.price === 'low' && min < 1000000) ||
            (this.price === 'mid' && min >= 1000000 && min <= 1500000) ||
            (this.price === 'high' && min > 1500000);

        return (
            (q === '' || d.search.includes(q)) &&
            (this.type === 'all' || d.type === this.type) &&
            (this.chip === 'all' || d.facilities.split('|').includes(this.chip)) &&
            priceOk
        );
    },
    apply() {
        let count = 0;
        this.$root.querySelectorAll('[data-kos-card]').forEach((el) => {
            const show = this.matches(el);
            el.hidden = !show;
            if (show) count++;
        });
        this.visible = count;
    },
    reset() {
        this.q = '';
        this.type = 'all';
        this.price = 'all';
        this.chip = 'all';
        this.apply();
    },
}));

/**
 * Form pengajuan sewa: ringkasan biaya mengikuti kamar & durasi.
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

/** Galeri foto dengan tombol sebelumnya/berikutnya. */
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

/** Input nominal: "1500000" → "1.500.000" saat diketik. */
Alpine.data('moneyInput', (initial = '') => ({
    display: initial ? Number(String(initial).replace(/\D/g, '')).toLocaleString('id-ID') : '',
    format(event) {
        const digits = event.target.value.replace(/\D/g, '');
        this.display = digits ? Number(digits).toLocaleString('id-ID') : '';
    },
}));

/** Tombol salin teks (link tagihan, kode pesanan). */
Alpine.data('copyText', (text) => ({
    copy() {
        navigator.clipboard?.writeText(text).then(
            () => Alpine.store('toast').show('Disalin ke clipboard.'),
            () => Alpine.store('toast').show('Gagal menyalin, salin manual ya.', 'info'),
        );
    },
}));

window.Alpine = Alpine;
window.rupiah = rupiah;
Alpine.start();
renderIcons();
