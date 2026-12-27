const TOKEN_KEY = 'sekolah_auth_token';

export function getToken() {
    return sessionStorage.getItem(TOKEN_KEY);
}

export function setToken(token) {
    sessionStorage.setItem(TOKEN_KEY, token);
}

export function clearToken() {
    sessionStorage.removeItem(TOKEN_KEY);
}

export class ApiError extends Error {
    constructor(status, message, errors = {}, data = null) {
        super(message);
        this.name = 'ApiError';
        this.status = status;
        this.errors = errors;
        this.data = data;
    }
}

/**
 * Permintaan JSON terautentikasi ke `/api/{path}`.
 */
export async function api(method, path, body = null) {
    const headers = { Accept: 'application/json' };
    const token = getToken();
    if (token) {
        headers.Authorization = `Bearer ${token}`;
    }

    let payload = body;
    if (body && !(body instanceof FormData)) {
        headers['Content-Type'] = 'application/json';
        payload = JSON.stringify(body);
    }

    const response = await fetch(`/api/${path}`, {
        method,
        headers,
        body: payload,
    }).catch(() => {
        throw new ApiError(0, 'Gagal terhubung. Periksa internet, lalu coba lagi.');
    });

    const text = await response.text();
    let data = null;
    try {
        data = text ? JSON.parse(text) : null;
    } catch {
        data = { message: 'Jawaban server belum bisa dibaca. Coba muat ulang halaman.' };
    }

    if (response.status === 401 && token && path !== 'login') {
        clearToken();
        window.location.href = '/login?expired=1';
        throw new ApiError(401, 'Sesi sudah berakhir. Silakan masuk kembali.');
    }

    if (!response.ok) {
        const errors = data?.errors && typeof data.errors === 'object' ? data.errors : {};
        let message = data?.message || 'Gagal memproses. Periksa internet, lalu coba lagi.';

        if (response.status === 429) {
            message = 'Terlalu banyak percobaan. Tunggu sebentar, lalu coba lagi.';
        } else if (response.status === 404) {
            message = 'Data tidak ditemukan atau fitur sedang dimatikan.';
        } else if (response.status === 403) {
            message = 'Anda tidak punya izin untuk tindakan ini.';
        }

        throw new ApiError(response.status, message, errors, data);
    }

    return data;
}
