const BULAN_PENDEK = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

export function formatRupiah(value) {
    const number = Number(value ?? 0);
    const sign = number < 0 ? '-' : '';
    const abs = Math.abs(Math.round(number));
    return `${sign}Rp${abs.toLocaleString('id-ID')}`;
}

export function parseRupiahDigits(raw) {
    const digits = String(raw ?? '').replace(/\D+/g, '');
    return digits ? Number.parseInt(digits, 10) : 0;
}

export function formatRupiahInput(raw) {
    const digits = String(raw ?? '').replace(/\D+/g, '');
    if (!digits) {
        return '';
    }
    return Number.parseInt(digits, 10).toLocaleString('id-ID');
}

export function formatTanggal(value) {
    if (!value) {
        return '–';
    }
    const iso = String(value).slice(0, 10);
    const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(iso);
    if (!match) {
        return String(value);
    }
    const year = Number(match[1]);
    const month = Number(match[2]) - 1;
    const day = Number(match[3]);
    return `${day} ${BULAN_PENDEK[month] ?? match[2]} ${year}`;
}

export function formatPeriode(period) {
    if (!period) {
        return '–';
    }
    if (period === 'once') {
        return 'Sekali bayar';
    }
    const match = /^(\d{4})-(\d{2})$/.exec(String(period));
    if (!match) {
        return String(period);
    }
    const month = Number(match[2]) - 1;
    return `${BULAN_PENDEK[month] ?? match[2]} ${match[1]}`;
}

export function formatJam(date = new Date()) {
    const value = date instanceof Date ? date : new Date(date);
    if (Number.isNaN(value.getTime())) {
        return '';
    }
    const h = String(value.getHours()).padStart(2, '0');
    const m = String(value.getMinutes()).padStart(2, '0');
    return `${h}:${m}`;
}

export function hariIniISO() {
    const now = new Date();
    const y = now.getFullYear();
    const m = String(now.getMonth() + 1).padStart(2, '0');
    const d = String(now.getDate()).padStart(2, '0');
    return `${y}-${m}-${d}`;
}

export function isOverdue(dueDate, status) {
    if (!dueDate || status === 'paid') {
        return false;
    }
    return String(dueDate).slice(0, 10) < hariIniISO();
}

export function debounce(fn, wait = 250) {
    let timer = null;
    return (...args) => {
        window.clearTimeout(timer);
        timer = window.setTimeout(() => fn(...args), wait);
    };
}
