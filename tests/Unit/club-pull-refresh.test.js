/**
 * Verifica el gesto de actualización y sus estados.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import {
    createPullRefresh
} from '../../resources/js/pull-refresh.js';

function touch(x, y) {
    return {
        touches: [{
            clientX: x,
            clientY: y
        }],
        target: {
            closest: () => null
        },
        cancelable: true,
        prevented: false,
        preventDefault() {
            this.prevented = true;
        },
    };
}

function screen(scrollY = 0) {
    globalThis.window = {
        scrollY
    };
    const state = createPullRefresh();
    state.calls = 0;
    state.$wire = {
        refreshData: async () => {
            state.calls++;
        }
    };
    return state;
}

test('pulling down from the top refreshes the wallet when released', async () => {
    const state = screen();
    state.begin(touch(100, 100));
    const movement = touch(100, 250);
    state.move(movement);
    assert.equal(movement.prevented, true);
    assert.equal(state.calls, 0);

    await state.finish();

    assert.equal(state.calls, 1);
    assert.equal(state.refreshing, false);
    assert.equal(state.distance, 0);
});

test('scrolling down the page does not start a refresh', async () => {
    const state = screen(150);
    state.begin(touch(100, 100));
    const movement = touch(100, 300);
    state.move(movement);

    await state.finish();

    assert.equal(state.calls, 0);
    assert.equal(movement.prevented, false);
});

test('a short pull does not refresh the wallet', async () => {
    const state = screen();
    state.begin(touch(100, 100));
    state.move(touch(100, 150));

    await state.finish();

    assert.equal(state.calls, 0);
    assert.equal(state.distance, 0);
});

test('horizontal table scrolling remains available', async () => {
    const state = screen();
    state.begin(touch(100, 100));
    const movement = touch(280, 120);
    state.move(movement);

    await state.finish();

    assert.equal(state.calls, 0);
    assert.equal(movement.prevented, false);
});

test('a second pull does not start a concurrent refresh', async () => {
    const state = screen();
    let complete;
    state.$wire.refreshData = () => {
        state.calls++;
        return new Promise(resolve => {
            complete = resolve;
        });
    };
    state.begin(touch(100, 100));
    state.move(touch(100, 250));
    const pending = state.finish();

    state.begin(touch(100, 100));
    state.move(touch(100, 250));
    await state.finish();

    assert.equal(state.calls, 1);
    assert.equal(state.refreshing, true);
    assert.equal(state.distance, 0);
    complete();
    await pending;
    assert.equal(state.refreshing, false);
});

test('a failed refresh resets the indicator so the user can retry', async () => {
    const state = screen();
    state.$wire.refreshData = async () => {
        throw new Error('Offline');
    };
    state.begin(touch(100, 100));
    state.move(touch(100, 250));

    await assert.rejects(state.finish(), /Offline/);

    assert.equal(state.refreshing, false);
    assert.equal(state.distance, 0);
});

test('a cancelled gesture does not refresh the wallet', async () => {
    const state = screen();
    state.begin(touch(100, 100));
    state.move(touch(100, 250));

    state.cancel();
    await state.finish();

    assert.equal(state.calls, 0);
    assert.equal(state.distance, 0);
});
