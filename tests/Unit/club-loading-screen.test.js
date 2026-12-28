/**
 * Verifica el indicador de carga durante peticiones y navegación.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import {
    installLoadingScreen
} from '../../resources/js/loading-screen.js';

function screen() {
    let overlay = {
        hidden: true
    };
    const attributes = {};
    const listeners = {};
    const windowListeners = {};
    const failures = {};
    let intercept;
    installLoadingScreen({
        document: {
            body: {
                dataset: {
                    clubLocalPages: JSON.stringify(['/', '/perfil/qr', '/monedero/qr'])
                }
            },
            getElementById: id => id === 'club-loading' ? overlay : {
                setAttribute: (name, value) => {
                    attributes[name] = value;
                },
            },
            addEventListener: (name, callback) => {
                listeners[name] = callback;
            },
        },
        window: {
            location: new URL('https://club.test/monedero'),
            addEventListener: (name, callback) => {
                windowListeners[name] = callback;
            },
        },
        Livewire: {
            interceptMessage: callback => {
                intercept = callback;
            },
            interceptRequest: callback => callback({
                onFailure: fn => {
                    failures.network = fn;
                },
                onCancel: fn => {
                    failures.cancel = fn;
                },
            }),
        },
    });
    return {
        get overlay() {
            return overlay;
        },
        attributes,
        listeners,
        windowListeners,
        failures,
        replacePage() {
            overlay = {
                hidden: true
            };
        },
        request() {
            const callbacks = {};
            intercept({
                onSend: fn => {
                    callbacks.send = fn;
                },
                onFinish: fn => {
                    callbacks.finish = fn;
                }
            });
            return callbacks;
        },
        navigate() {
            listeners['livewire:navigate']({
                defaultPrevented: false
            });
        },
    };
}

test('a Livewire request shows and clears the overlay', () => {
    const page = screen();
    const request = page.request();
    request.send();
    assert.equal(page.overlay.hidden, false);
    request.finish();
    assert.equal(page.overlay.hidden, true);
    assert.equal(page.attributes['aria-busy'], 'false');
});

test('concurrent requests keep loading until both finish', () => {
    const page = screen();
    const first = page.request();
    const second = page.request();
    first.send();
    second.send();
    first.finish();
    assert.equal(page.overlay.hidden, false);
    second.finish();
    assert.equal(page.overlay.hidden, true);
});

test('navigate completes on the replacement DOM and subsequent requests still work', () => {
    const page = screen();
    page.navigate();
    assert.equal(page.overlay.hidden, false);
    page.replacePage();
    page.listeners['livewire:navigated']();
    assert.equal(page.overlay.hidden, true);
    const request = page.request();
    request.send();
    assert.equal(page.overlay.hidden, false);
    request.finish();
    assert.equal(page.overlay.hidden, true);
});

test('a prevented navigation does not start loading', () => {
    const page = screen();
    page.listeners['livewire:navigate']({
        defaultPrevented: true
    });
    assert.equal(page.overlay.hidden, true);
});

test('restoring a cached history page does not display the spinner', () => {
    const page = screen();
    page.listeners['livewire:navigate']({
        detail: {
            url: new URL('https://club.test/mis-reservaciones'),
            history: true,
            cached: true
        },
    });
    assert.equal(page.overlay.hidden, true);
});

test('history navigation still loads when Livewire has no saved page', () => {
    const page = screen();
    page.listeners['livewire:navigate']({
        detail: {
            url: new URL('https://club.test/mis-reservaciones'),
            history: true,
            cached: false
        },
    });
    assert.equal(page.overlay.hidden, false);
});

test('profile and personal QR navigation do not show the spinner', () => {
    for (const path of ['/', '/perfil/qr', '/monedero/qr']) {
        const page = screen();
        page.listeners['livewire:navigate']({
            detail: {
                url: new URL(path, 'https://club.test')
            }
        });
        assert.equal(page.overlay.hidden, true);
    }
});

test('quiet navigation does not hide another action still loading', () => {
    const page = screen();
    const request = page.request();
    request.send();
    page.listeners['livewire:navigate']({
        detail: {
            url: new URL('https://club.test/')
        }
    });
    assert.equal(page.overlay.hidden, false);
    request.finish();
    assert.equal(page.overlay.hidden, true);
});

test('a failed or cancelled navigation dismisses loading', () => {
    for (const outcome of ['network', 'cancel']) {
        const page = screen();
        page.navigate();
        page.failures[outcome]();
        assert.equal(page.overlay.hidden, true);
    }
});

test('finishing a navigation does not hide an unrelated active request', () => {
    const page = screen();
    const request = page.request();
    request.send();
    page.navigate();
    page.listeners['livewire:navigated']();
    assert.equal(page.overlay.hidden, false);
    request.finish();
    assert.equal(page.overlay.hidden, true);
});
