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
    });

    const text = await response.text();
    let data = null;
    try {
        data = text ? JSON.parse(text) : null;
    } catch {
        data = { message: 'Jawaban server tidak dapat dibaca.' };
    }

    if (response.status === 401 && token && path !== 'login') {
        clearToken();
        window.location.href = '/login?expired=1';
        throw new ApiError(401, 'Sesi telah berakhir. Silakan masuk kembali.');
    }

    if (!response.ok) {
        const errors = data?.errors && typeof data.errors === 'object' ? data.errors : {};
        let message = data?.message || 'Permintaan gagal diproses.';

        if (response.status === 429) {
            message = 'Terlalu banyak percobaan. Silakan tunggu sebentar lalu coba lagi.';
        } else if (response.status === 404) {
            message = 'Data tidak ditemukan atau modul sedang dimatikan.';
        } else if (response.status === 403) {
            message = 'Anda tidak memiliki izin untuk tindakan ini.';
        }

        throw new ApiError(response.status, message, errors, data);
    }

    return data;
}
