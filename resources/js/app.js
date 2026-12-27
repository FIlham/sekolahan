import { ROLE_HOME, ROLE_LABELS, ROLE_NAV, fetchMe, logout } from './lib/auth.js';
import { createIcon, el } from './lib/ui.js';
import { initLoginPage } from './pages/login.js';
import { initRingkasanPage } from './pages/ringkasan.js';
import { initSiswaPage } from './pages/siswa.js';
import { initPresensiPage } from './pages/presensi.js';
import { initTagihanPage } from './pages/tagihan.js';
import { initTagihanBuatPage } from './pages/tagihan-buat.js';
import { initKuitansiPage } from './pages/kuitansi.js';
import { initTagihanAnakPage } from './pages/tagihan-anak.js';

const PAGE_HANDLERS = {
    login: { init: initLoginPage, public: true },
    ringkasan: { init: initRingkasanPage },
    siswa: { init: initSiswaPage },
    presensi: { init: initPresensiPage },
    tagihan: { init: initTagihanPage },
    'tagihan-buat': { init: initTagihanBuatPage },
    kuitansi: { init: initKuitansiPage },
    'tagihan-anak': { init: initTagihanAnakPage },
};

function setupMobileSidebar() {
    const sidebar = document.getElementById('app-sidebar');
    const backdrop = document.getElementById('sidebar-backdrop');
    const openBtn = document.getElementById('sidebar-open');
    const closeBtn = document.getElementById('sidebar-close');
    if (!sidebar || !backdrop || !openBtn || !closeBtn) {
        return;
    }

    const setOpen = (isOpen) => {
        sidebar.classList.toggle('-translate-x-full', !isOpen);
        backdrop.hidden = !isOpen;
        openBtn.setAttribute('aria-expanded', String(isOpen));
        if (isOpen) {
            closeBtn.focus();
        } else if (document.activeElement === closeBtn) {
            openBtn.focus();
        }
    };

    openBtn.addEventListener('click', () => setOpen(true));
    closeBtn.addEventListener('click', () => setOpen(false));
    backdrop.addEventListener('click', () => setOpen(false));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !backdrop.hidden) {
            setOpen(false);
        }
    });
}

function renderSidebarNav(role) {
    const nav = document.getElementById('sidebar-nav');
    if (!nav) {
        return;
    }

    const currentPath = window.location.pathname;
    const items = ROLE_NAV[role] ?? [];

    nav.replaceChildren(
        ...items.map((item) => {
            const isActive =
                currentPath === item.href ||
                (item.href === '/tagihan' && currentPath.startsWith('/tagihan/'));

            return el(
                'a',
                {
                    href: item.href,
                    'aria-current': isActive ? 'page' : null,
                    class: [
                        'flex min-h-12 items-center gap-3 rounded-control px-3 text-base transition-colors lg:min-h-10 lg:text-sm',
                        isActive
                            ? 'bg-selected font-semibold text-ink'
                            : 'font-medium text-ink-muted hover:bg-surface-subtle hover:text-ink',
                    ].join(' '),
                },
                createIcon(item.icon, `size-5 shrink-0 lg:size-4 ${isActive ? 'text-ink' : 'text-ink-muted'}`),
                el('span', {}, item.label),
            );
        }),
    );
}

async function bootstrap() {
    const page = document.body.dataset.page;
    const handler = PAGE_HANDLERS[page];
    if (!handler) {
        return;
    }

    if (handler.public) {
        await handler.init();
        return;
    }

    const user = await fetchMe();
    if (!user) {
        window.location.href = '/login';
        return;
    }

    const allowedRoles = (document.body.dataset.allowedRoles || '')
        .split(',')
        .map((r) => r.trim())
        .filter(Boolean);

    const authGate = document.getElementById('auth-gate');
    const shell = document.getElementById('app-shell');
    const denied = document.getElementById('access-denied');

    if (allowedRoles.length && !allowedRoles.includes(user.role)) {
        if (authGate) {
            authGate.hidden = true;
        }
        if (denied) {
            denied.hidden = false;
            const homeLink = document.getElementById('access-denied-home');
            if (homeLink) {
                homeLink.href = ROLE_HOME[user.role] ?? '/login';
            }
        }
        return;
    }

    if (shell) {
        renderSidebarNav(user.role);
        setupMobileSidebar();

        const userNameEl = document.getElementById('sidebar-user-name');
        const userRoleEl = document.getElementById('sidebar-user-role');
        if (userNameEl) {
            userNameEl.textContent = user.name;
        }
        if (userRoleEl) {
            userRoleEl.textContent = ROLE_LABELS[user.role] ?? user.role;
        }

        const logoutBtn = document.getElementById('btn-logout');
        if (logoutBtn) {
            logoutBtn.addEventListener('click', logout);
        }

        if (authGate) {
            authGate.hidden = true;
        }
        shell.hidden = false;
    } else if (authGate) {
        authGate.hidden = true;
    }

    await handler.init(user);
}

bootstrap();
