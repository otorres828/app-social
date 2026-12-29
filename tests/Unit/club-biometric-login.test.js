/**
 * Verifica que el desbloqueo espere la aceptación del evento biométrico nativo.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { installBiometricLogin } from '../../resources/js/biometric-login.js';

function screen(status = 200, accepted = true) {
    const events = [];
    const window = {
        location: new URL('https://club.test/login'),
        fetch: async () => new Response(JSON.stringify({ success: accepted }), { status }),
    };
    installBiometricLogin({ window, Livewire: { dispatch: event => events.push(event) } });
    return { window, events };
}

const body = JSON.stringify({ event: 'Native\\Mobile\\Events\\Biometric\\Completed', payload: { success: true } });

test('the signed event endpoint must finish before Livewire attempts to unlock', async () => {
    const page = screen();
    const response = await page.window.fetch('/_native/api/events', { body });
    assert.deepEqual(page.events, ['club:biometric-completed']);
    assert.deepEqual(await response.json(), { success: true });
});

test('rejected or malformed events never initiate an unlock', async () => {
    for (const [status, accepted] of [[403, false], [200, false]]) {
        const page = screen(status, accepted);
        await page.window.fetch('/_native/api/events', { body });
        assert.deepEqual(page.events, []);
    }
    const page = screen();
    await page.window.fetch('/_native/api/events', { body: 'invalid' });
    assert.deepEqual(page.events, []);
});

test('unrelated native events and remote endpoints do not trigger biometric login', async () => {
    const page = screen();
    await page.window.fetch('https://other.test/_native/api/events', { body });
    await page.window.fetch('/livewire/update', { body });
    await page.window.fetch('/_native/api/events', { body: JSON.stringify({ event: 'OtherEvent' }) });
    assert.deepEqual(page.events, []);
});
