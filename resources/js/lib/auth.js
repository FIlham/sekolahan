import { api, clearToken, getToken } from './api.js';

export const ROLE_LABELS = {
    admin: 'Admin',
    bendahara: 'Bendahara',
    guru: 'Guru wali',
    kepsek: 'Kepala sekolah',
    ortu: 'Orang tua',
};

export const ROLE_HOME = {
    admin: '/ringkasan',
    kepsek: '/ringkasan',
    bendahara: '/tagihan',
    guru: '/presensi',
    ortu: '/tagihan-anak',
};

export const ROLE_NAV = {
    admin: [
        { label: 'Ringkasan', href: '/ringkasan', icon: 'home' },
        { label: 'Siswa', href: '/siswa', icon: 'users' },
        { label: 'Presensi', href: '/presensi', icon: 'clipboard-check' },
        { label: 'Tagihan', href: '/tagihan', icon: 'receipt' },
    ],
    kepsek: [
        { label: 'Ringkasan', href: '/ringkasan', icon: 'home' },
        { label: 'Siswa', href: '/siswa', icon: 'users' },
        { label: 'Tagihan', href: '/tagihan', icon: 'receipt' },
    ],
    bendahara: [
        { label: 'Tagihan', href: '/tagihan', icon: 'receipt' },
        { label: 'Siswa', href: '/siswa', icon: 'users' },
    ],
    guru: [
        { label: 'Presensi', href: '/presensi', icon: 'clipboard-check' },
    ],
    ortu: [
        { label: 'Tagihan anak', href: '/tagihan-anak', icon: 'receipt' },
    ],
};

export async function fetchMe() {
    if (!getToken()) {
        return null;
    }

    try {
        return await api('GET', 'me');
    } catch {
        clearToken();
        return null;
    }
}

export async function logout() {
    try {
        if (getToken()) {
            await api('POST', 'logout');
        }
    } catch {
        // Token tetap dihapus di sisi klien meski permintaan gagal.
    } finally {
        clearToken();
        window.location.href = '/login';
    }
}
