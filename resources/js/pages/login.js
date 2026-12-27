import { api, setToken } from '../lib/api.js';
import { ROLE_HOME, fetchMe } from '../lib/auth.js';
import { clearFormErrors, setFieldError } from '../lib/ui.js';

export async function initLoginPage() {
    const existing = await fetchMe();
    if (existing) {
        window.location.href = ROLE_HOME[existing.role] ?? '/ringkasan';
        return;
    }

    const params = new URLSearchParams(window.location.search);
    const expiredBox = document.getElementById('login-expired');
    if (params.get('expired') === '1' && expiredBox) {
        expiredBox.hidden = false;
    }

    const form = document.getElementById('login-form');
    const alertBox = document.getElementById('login-alert');
    const alertText = document.getElementById('login-alert-text');
    const submitBtn = document.getElementById('login-submit');
    const passwordInput = document.getElementById('login-password');
    const toggleBtn = document.getElementById('toggle-password');

    if (toggleBtn && passwordInput) {
        const showIcon = toggleBtn.querySelector('[data-eye-show]');
        const hideIcon = toggleBtn.querySelector('[data-eye-hide]');
        const toggleLabel = toggleBtn.querySelector('[data-toggle-label]');
        toggleBtn.addEventListener('click', () => {
            const willShow = passwordInput.type === 'password';
            passwordInput.type = willShow ? 'text' : 'password';
            toggleBtn.setAttribute('aria-pressed', String(willShow));
            toggleBtn.setAttribute('aria-label', willShow ? 'Sembunyikan password' : 'Tampilkan password');
            if (showIcon) {
                showIcon.hidden = willShow;
            }
            if (hideIcon) {
                hideIcon.hidden = !willShow;
            }
            if (toggleLabel) {
                toggleLabel.textContent = willShow ? 'Sembunyi' : 'Lihat';
            }
        });
    }

    const showAlert = (message) => {
        if (alertText) {
            alertText.textContent = message;
        }
        if (alertBox) {
            alertBox.hidden = false;
        }
    };

    const hideAlert = () => {
        if (alertBox) {
            alertBox.hidden = true;
        }
    };

    const performLogin = async (email, password) => {
        hideAlert();
        clearFormErrors(form);
        if (expiredBox) {
            expiredBox.hidden = true;
        }

        if (!email) {
            setFieldError(form, 'email', 'Email wajib diisi.');
            form.querySelector('[name="email"]')?.focus();
            return;
        }
        if (!password) {
            setFieldError(form, 'password', 'Password wajib diisi.');
            form.querySelector('[name="password"]')?.focus();
            return;
        }

        submitBtn.disabled = true;
        const originalLabel = submitBtn.textContent;
        submitBtn.textContent = 'Memproses…';

        try {
            const result = await api('POST', 'login', { email, password });
            setToken(result.token);
            window.location.href = ROLE_HOME[result.user.role] ?? '/ringkasan';
        } catch (error) {
            if (error.status === 429) {
                showAlert('Terlalu banyak percobaan masuk. Tunggu sebentar, lalu coba lagi.');
            } else if (error.status === 422) {
                const emailMsg = error.errors?.email?.[0];
                const passwordMsg = error.errors?.password?.[0];
                if (emailMsg && /salah/i.test(emailMsg)) {
                    showAlert('Email atau password salah. Periksa kembali lalu coba lagi.');
                } else {
                    if (emailMsg) {
                        setFieldError(form, 'email', emailMsg);
                    }
                    if (passwordMsg) {
                        setFieldError(form, 'password', passwordMsg);
                    }
                    if (!emailMsg && !passwordMsg) {
                        showAlert(error.message);
                    }
                }
            } else {
                showAlert('Gagal masuk. Periksa internet, lalu coba lagi.');
            }
            submitBtn.disabled = false;
            submitBtn.textContent = originalLabel;
        }
    };

    form?.addEventListener('submit', (event) => {
        event.preventDefault();
        const email = form.elements.email.value.trim();
        const password = form.elements.password.value;
        performLogin(email, password);
    });

    document.querySelectorAll('[data-demo-email]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const email = btn.dataset.demoEmail;
            form.elements.email.value = email;
            form.elements.password.value = 'password';
            performLogin(email, 'password');
        });
    });
}
