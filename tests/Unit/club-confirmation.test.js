/**
 * Verifica la confirmación y cancelación de las acciones del usuario.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import {
    createConfirmation
} from '../../resources/js/confirmation.js';

function confirmation() {
    const state = createConfirmation();
    state.$refs = {
        dialog: {
            open: false,
            showModal() {
                this.open = true;
            },
            close() {
                this.open = false;
            },
        },
        cancel: {
            focus() {}
        },
    };
    state.$nextTick = callback => callback();
    return state;
}

test('opening asks for confirmation without executing the action', () => {
    const state = confirmation();
    let calls = 0;
    state.open({
        message: '¿Cancelar?',
        action: () => calls++
    });
    assert.equal(state.message, '¿Cancelar?');
    assert.equal(state.$refs.dialog.open, true);
    assert.equal(calls, 0);
    state.confirm();
    state.confirm();
    assert.equal(calls, 1);
});

test('No, close, Escape and navigation dismiss the pending action', () => {
    const state = confirmation();
    let calls = 0;
    state.open({
        message: '¿Cancelar?',
        action: () => calls++
    });
    state.dismiss();
    state.confirm();
    assert.equal(calls, 0);
    assert.equal(state.$refs.dialog.open, false);
});

test('logout executes after one alert and can be cancelled before accepting', () => {
    const state = confirmation();
    let calls = 0;
    const request = {
        message: '¿Salir?',
        action: () => calls++
    };
    state.open(request);
    assert.equal(state.$refs.dialog.open, true);
    assert.equal(calls, 0);
    state.dismiss();
    assert.equal(calls, 0);
    state.open(request);
    state.confirm();
    assert.equal(calls, 1);
    assert.equal(state.$refs.dialog.open, false);
});

test('another click cannot replace the action while the dialog is open', () => {
    const state = confirmation();
    let selected = '';
    state.open({
        message: 'Primera',
        action: () => {
            selected = 'first';
        }
    });
    state.open({
        message: 'Segunda',
        action: () => {
            selected = 'second';
        }
    });
    state.confirm();
    assert.equal(selected, 'first');
});
