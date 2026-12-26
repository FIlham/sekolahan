import { createIcon, el } from '../lib/ui.js';

let activeMenuCleanup = null;

export function closeActiveContextMenu(restoreFocus = false) {
    if (activeMenuCleanup) {
        activeMenuCleanup(restoreFocus);
        activeMenuCleanup = null;
    }
}

/**
 * Membuka menu konteks aksesibel yang menempel pada tombol titik tiga (⋮).
 * Mendukung navigasi keyboard (ArrowUp/Down, Home, End, Escape) dan auto-flip
 * agar menu pada baris bawah tidak tertutup sticky bar Simpan.
 */
export function openContextMenu({ trigger, items, onClose }) {
    closeActiveContextMenu(false);

    const menuId = `ctx-menu-${Math.random().toString(36).slice(2, 9)}`;
    const menu = el('div', {
        id: menuId,
        role: 'menu',
        class: 'context-menu',
    });

    const buttons = [];

    items.forEach((item) => {
        if (item.separator) {
            menu.append(el('div', { role: 'separator', class: 'my-1 border-t border-line' }));
            return;
        }

        const isRadio = item.role === 'menuitemradio';
        const btn = el(
            'button',
            {
                type: 'button',
                role: item.role ?? 'menuitem',
                'aria-checked': isRadio ? String(Boolean(item.checked)) : null,
                tabindex: -1,
                class: 'context-menu-item',
                onClick: () => {
                    closeActiveContextMenu(true);
                    item.onSelect?.();
                },
            },
            el(
                'span',
                { class: 'flex items-center gap-2.5' },
                item.icon ? createIcon(item.icon, `size-4 shrink-0 ${item.iconClass ?? 'text-ink-muted'}`) : null,
                el('span', {}, item.label),
            ),
            isRadio && item.checked ? createIcon('check', 'size-4 shrink-0 text-accent') : null,
        );

        buttons.push(btn);
        menu.append(btn);
    });

    document.body.append(menu);
    trigger.setAttribute('aria-expanded', 'true');
    trigger.setAttribute('aria-controls', menuId);

    // Posisikan di kanan-bawah tombol; balik ke atas bila ruang bawah tidak cukup (mis. dekat sticky footer).
    const rect = trigger.getBoundingClientRect();
    const menuRect = menu.getBoundingClientRect();
    const pad = 8;
    const stickyClearance = 84;

    let left = rect.right - menuRect.width;
    left = Math.max(pad, Math.min(left, window.innerWidth - menuRect.width - pad));

    const spaceBelow = window.innerHeight - rect.bottom - stickyClearance;
    const top =
        spaceBelow < menuRect.height && rect.top > menuRect.height + pad
            ? rect.top - menuRect.height - 6
            : Math.min(rect.bottom + 6, window.innerHeight - menuRect.height - pad);

    menu.style.left = `${left}px`;
    menu.style.top = `${Math.max(pad, top)}px`;

    const focusIndex = (idx) => {
        if (!buttons.length) {
            return;
        }
        const safe = (idx + buttons.length) % buttons.length;
        buttons[safe].focus();
    };

    const checkedIdx = buttons.findIndex((b) => b.getAttribute('aria-checked') === 'true');
    focusIndex(checkedIdx >= 0 ? checkedIdx : 0);

    const onKeyDown = (event) => {
        const current = buttons.indexOf(document.activeElement);
        switch (event.key) {
            case 'Escape':
                event.preventDefault();
                closeActiveContextMenu(true);
                break;
            case 'ArrowDown':
                event.preventDefault();
                focusIndex(current + 1);
                break;
            case 'ArrowUp':
                event.preventDefault();
                focusIndex(current - 1);
                break;
            case 'Home':
                event.preventDefault();
                focusIndex(0);
                break;
            case 'End':
                event.preventDefault();
                focusIndex(buttons.length - 1);
                break;
            case 'Tab':
                closeActiveContextMenu(false);
                break;
            default:
                break;
        }
    };

    const onPointerDown = (event) => {
        if (!menu.contains(event.target) && !trigger.contains(event.target)) {
            closeActiveContextMenu(false);
        }
    };

    const onDismissEvent = () => closeActiveContextMenu(false);

    document.addEventListener('keydown', onKeyDown);
    document.addEventListener('pointerdown', onPointerDown, true);
    window.addEventListener('resize', onDismissEvent);
    window.addEventListener('scroll', onDismissEvent, true);

    activeMenuCleanup = (restoreFocus) => {
        document.removeEventListener('keydown', onKeyDown);
        document.removeEventListener('pointerdown', onPointerDown, true);
        window.removeEventListener('resize', onDismissEvent);
        window.removeEventListener('scroll', onDismissEvent, true);
        menu.remove();
        trigger.setAttribute('aria-expanded', 'false');
        trigger.removeAttribute('aria-controls');
        if (restoreFocus) {
            trigger.focus();
        }
        onClose?.();
    };
}
