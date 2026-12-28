/**
 * Verifica el regreso al historial de Livewire y sus alternativas para accesos directos o cambios de sesión.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import {
    installBackNavigation
} from '../../resources/js/back-navigation.js';

function screen(path = '/mis-reservaciones') {
    const listeners = {};
    const body = {
        dataset: {
            clubSessionContext: 'account-one'
        }
    };
    const window = {
        location: new URL(path, 'https://club.test'),
        history: {
            back: () => {
                calls.back++;
            }
        },
    };
    const calls = {
        back: 0,
        navigate: []
    };
    installBackNavigation({
        document: {
            body,
            addEventListener: (name, callback) => {
                listeners[name] = callback;
            },
        },
        window,
        Livewire: {
            navigate: url => {
                calls.navigate.push(url);
            }
        },
    });

    return {
        calls,
        body,
        visit(destination) {
            const url = new URL(destination, window.location);
            listeners['livewire:navigate']({
                detail: {
                    url,
                    history: false
                }
            });
            window.location = url;
            listeners['livewire:navigated']();
        },
        back(destination = '/mis-reservaciones') {
            listeners.click({
                target: {
                    closest: () => ({
                        dataset: {
                            clubBack: destination
                        }
                    })
                },
                preventDefault() {},
            });
        },
    };
}

test('returning from a reservation QR restores history without starting another Livewire request', () => {
    const page = screen();
    page.visit('/mis-reservaciones/81/qr');
    page.back();
    assert.equal(page.calls.back, 1);
    assert.deepEqual(page.calls.navigate, []);
});

test('returning from an event QR restores its previous event list', () => {
    const page = screen('/mis-eventos');
    page.visit('/mis-eventos/71/qr');
    page.back('/mis-eventos');
    assert.equal(page.calls.back, 1);
    assert.deepEqual(page.calls.navigate, []);
});

test('a QR opened directly navigates safely to the reservation list', () => {
    const page = screen('/mis-reservaciones/81/qr');
    page.back();
    assert.equal(page.calls.back, 0);
    assert.deepEqual(page.calls.navigate, ['https://club.test/mis-reservaciones']);
});

test('a different previous page does not replace the expected return destination', () => {
    const page = screen('/notificaciones');
    page.visit('/mis-reservaciones/81/qr');
    page.back();
    assert.equal(page.calls.back, 0);
    assert.deepEqual(page.calls.navigate, ['https://club.test/mis-reservaciones']);
});

test('changing accounts prevents restoring a snapshot from the previous account', () => {
    const page = screen();
    page.visit('/mis-reservaciones/81/qr');
    page.body.dataset.clubSessionContext = 'account-two';
    page.back();
    assert.equal(page.calls.back, 0);
    assert.deepEqual(page.calls.navigate, ['https://club.test/mis-reservaciones']);
});

test('double tapping the return button only moves back once', () => {
    const page = screen();
    page.visit('/mis-reservaciones/81/qr');
    page.back();
    page.back();
    assert.equal(page.calls.back, 1);
    assert.deepEqual(page.calls.navigate, []);
});

test('return destinations cannot send navigation outside the application', () => {
    const page = screen('/mis-reservaciones/81/qr');
    page.back('https://outside.test/');
    assert.equal(page.calls.back, 0);
    assert.deepEqual(page.calls.navigate, []);
});
