/**
 * Verifica los avisos, las cabeceras y los bloqueos del modo sin conexión.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import {
    installOffline
} from '../../resources/js/offline.js';

function screen(online = true) {
    const listeners = {};
    const events = {};
    const stores = {};
    const calls = [];
    let serverStatus = 'unknown';
    let offlineClass = false;
    const document = {
        body: {
            dataset: {
                clubOnlineRoutes: '["^/eventos/[0-9]+$", "^/reservar/.+"]'
            }
        },
        documentElement: {
            classList: {
                toggle: (_, value) => {
                    offlineClass = value;
                }
            }
        },
        querySelectorAll: () => [],
        addEventListener: (name, listener) => {
            listeners[name] = listener;
        },
        dispatchEvent: () => {},
    };
    const window = {
        location: new URL('https://club.test/monedero'),
        navigator: {
            onLine: online
        },
        Headers,
        CustomEvent: class {},
        addEventListener: (name, listener) => {
            events[name] = listener;
        },
        fetch: async (input, options) => {
            calls.push({
                input,
                options
            });
            return {
                headers: new Headers({
                    'X-Club-Connection': serverStatus
                })
            };
        },
    };
    installOffline({
        document,
        window,
        Alpine: {
            store(name, value) {
                if (value) stores[name] = value;
                return stores[name];
            },
        }
    });
    return {
        window,
        calls,
        listeners,
        events,
        get offline() {
            return offlineClass;
        },
        status(value) {
            serverStatus = value;
        },
        click(href, mutation = false, offlineAllowed = false) {
            let prevented = false;
            listeners.click({
                target: {
                    closest: () => ({
                        href,
                        hasAttribute: name => (mutation && name === 'data-club-online-only') || (offlineAllowed && name === 'data-club-offline-allowed')
                    })
                },
                preventDefault: () => {
                    prevented = true;
                },
                stopImmediatePropagation() {},
            });
            return prevented;
        },
    };
}

test('device offline state is sent only to the local app and preserves existing headers', async () => {
    const page = screen(false);
    await page.window.fetch('/livewire/update', {
        headers: {
            'X-CSRF-TOKEN': 'test-csrf'
        }
    });
    assert.equal(page.calls[0].options.headers.get('X-Club-Offline'), '1');
    assert.equal(page.calls[0].options.headers.get('X-CSRF-TOKEN'), 'test-csrf');
    await page.window.fetch('https://cdn.test/image.png', {});
    assert.equal(page.calls[1].options.headers, undefined);
    assert.equal(page.offline, true);
});

test('API connectivity failure keeps the offline banner across local navigation', async () => {
    const page = screen();
    page.status('offline');
    await page.window.fetch('/monedero');
    assert.equal(page.offline, true);
    page.status('unknown');
    await page.window.fetch('/perfil/qr');
    assert.equal(page.calls[1].options.headers.get('X-Club-Offline'), '1');
    assert.equal(page.offline, true);
});

test('pulling to refresh may reconnect but never overrides the device offline state', async () => {
    const page = screen();
    page.status('offline');
    await page.window.fetch('/monedero');
    page.status('online');
    const refresh = {
        body: JSON.stringify({
            components: [{
                calls: [{
                    method: 'refreshData'
                }]
            }]
        })
    };
    await page.window.fetch('/livewire/update', refresh);
    assert.equal(page.calls[1].options.headers.get('X-Club-Offline'), '0');
    assert.equal(page.offline, false);
    page.events.offline();
    await page.window.fetch('/livewire/update', refresh);
    assert.equal(page.calls[2].options.headers.get('X-Club-Offline'), '1');
    assert.equal(page.offline, true);
});

test('offline navigation permits histories and QR but blocks booking links and cancellations', () => {
    const page = screen(false);
    assert.equal(page.click('https://club.test/mis-reservaciones'), false);
    assert.equal(page.click('https://club.test/mis-reservaciones/81/qr'), false);
    assert.equal(page.click('https://club.test/monedero/qr'), false);
    assert.equal(page.click('https://club.test/eventos/91'), true);
    assert.equal(page.click('https://club.test/reservar/comunes/1'), true);
    assert.equal(page.click(undefined, true), true);
});

test('reconnection restores online navigation', () => {
    const page = screen(false);
    page.events.online();
    assert.equal(page.offline, false);
    assert.equal(page.click('https://club.test/eventos/91'), false);
});

test('forms are blocked offline while local logout is allowed', () => {
    const page = screen(false);
    let prevented = 0;
    const submit = allowed => page.listeners.submit({
        target: {
            hasAttribute: name => allowed && name === 'data-club-offline-allowed'
        },
        preventDefault: () => {
            prevented++;
        },
        stopImmediatePropagation() {},
    });
    submit(false);
    assert.equal(prevented, 1);
    submit(true);
    assert.equal(prevented, 1);
});

test('biometric unlock is allowed offline while API mutations remain blocked', () => {
    const page = screen(false);
    assert.equal(page.click(undefined, true, true), false);
    assert.equal(page.click(undefined, true), true);
});
