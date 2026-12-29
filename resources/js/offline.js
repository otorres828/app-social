/**
 * Mantiene el aviso sin conexión y bloquea operaciones que necesitan internet.
 */

export function installOffline({
    document,
    window,
    Alpine
}) {
    const state = {
        disconnected: window.navigator.onLine === false,
        unavailable: document.body?.dataset.clubConnection === 'offline',
        get offline() {
            return this.disconnected || this.unavailable;
        },
    };
    Alpine.store('clubConnection', state);
    const connection = () => Alpine.store('clubConnection');
    const update = () => {
        document.documentElement.classList.toggle('club-is-offline', connection().offline);
        document.querySelectorAll('a[href]').forEach(link => {
            if (blockedUrl(link.href)) {
                link.setAttribute('data-club-online-link', '');
                link.setAttribute('aria-disabled', String(connection().offline));
            }
        });
        document.querySelectorAll('[data-club-online-only], [wire\\:click]').forEach(control => {
            control.setAttribute('aria-disabled', String(connection().offline && !control.hasAttribute('data-club-offline-allowed')));
        });
        document.dispatchEvent(new window.CustomEvent('club:connection'));
    };
    const blockedUrl = (value) => {
        const url = new URL(value, window.location.href);
        if (url.origin !== window.location.origin) return false;
        const patterns = JSON.parse(document.body?.dataset.clubOnlineRoutes ?? '[]');
        return patterns.some(pattern => new RegExp(pattern).test(url.pathname));
    };
    const stop = (event) => {
        if (!connection().offline) return;
        const control = event.target.closest('[data-club-online-only], [wire\\:click], a[href]');
        if (control?.hasAttribute('data-club-offline-allowed')) return;
        const mutation = control?.hasAttribute('data-club-online-only') || control?.hasAttribute('wire:click');
        if (!control || (!mutation && !blockedUrl(control.href))) return;
        event.preventDefault();
        event.stopImmediatePropagation();
    };
    document.addEventListener('click', stop, true);
    document.addEventListener('mousedown', stop, true);
    document.addEventListener('touchstart', stop, {
        capture: true,
        passive: false
    });
    document.addEventListener('submit', (event) => {
        if (connection().offline && !event.target.hasAttribute('data-club-offline-allowed')) {
            event.preventDefault();
            event.stopImmediatePropagation();
        }
    }, true);
    document.addEventListener('livewire:navigate', (event) => {
        if (connection().offline && blockedUrl(event.detail.url)) event.preventDefault();
    });
    window.addEventListener('offline', () => {
        connection().disconnected = true;
        update();
    });
    window.addEventListener('online', () => {
        connection().disconnected = false;
        connection().unavailable = false;
        update();
    });
    document.addEventListener('livewire:navigated', update);

    const fetch = window.fetch.bind(window);
    window.fetch = async (input, options = {}) => {
        const inputUrl = typeof input === 'string' || input instanceof URL ? input : input.url;
        const url = new URL(inputUrl, window.location.href);
        if (url.protocol !== window.location.protocol || url.host !== window.location.host) return fetch(input, options);
        const headers = new window.Headers(options.headers ?? input?.headers);
        const refreshing = typeof options.body === 'string' && /"method"\s*:\s*"refreshData"/.test(options.body);
        const offline = connection().disconnected || (connection().unavailable && !refreshing);
        headers.set('X-Club-Offline', offline ? '1' : '0');
        const response = await fetch(input, {
            ...options,
            headers
        });
        const status = response.headers.get('X-Club-Connection');
        if (status === 'offline' || status === 'online') {
            connection().unavailable = status === 'offline';
            update();
        }
        return response;
    };
    update();
}
