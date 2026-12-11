import test from 'node:test';
import assert from 'node:assert/strict';
import { shopCatalog } from '../../resources/js/shop-catalog.js';

function setup() {
    const requests = [], writes = [], history = [];
    globalThis.window = { location: { href: 'https://shop.test/shop' }, addEventListener() {}, removeEventListener() {} };
    globalThis.document = { activeElement: null };
    globalThis.history = { pushState: (_, __, url) => history.push(url) };
    globalThis.fetch = (url, options) => new Promise((resolve, reject) => requests.push({ url, options, resolve, reject }));
    const region = name => ({
        markup: name,
        get innerHTML() { return this.markup; },
        set innerHTML(value) { writes.push(name); this.markup = value; },
        querySelectorAll: () => [], contains: () => false,
    });
    const component = shopCatalog();
    component.$refs = { controls: region('controls'), results: region('results') };
    component.$nextTick = callback => callback();
    component.init();
    const complete = (index, controls, results) => requests[index].resolve({ ok: true, json: async () => ({ controls, results }) });
    return { component, requests, writes, history, complete };
}

test('duplicate taps share the pending request and unchanged results retain their DOM', async () => {
    const { component, requests, writes, complete } = setup();
    const first = component.load('https://shop.test/shop?category=2');
    await component.load('https://shop.test/shop?category=2');
    assert.equal(requests.length, 1);
    complete(0, 'controls', 'results');
    await first;
    assert.deepEqual(writes, []);
    await component.load('https://shop.test/shop?category=2');
    assert.equal(requests.length, 1);
});

test('a slower superseded response cannot replace the latest results or history', async () => {
    const { component, requests, complete, history } = setup();
    const old = component.load('https://shop.test/shop?category=2');
    const latest = component.load('https://shop.test/shop?category=3');
    assert.equal(requests[0].options.signal.aborted, true);
    complete(1, 'latest controls', 'latest results'); await latest;
    complete(0, 'old controls', 'old results'); await old;
    assert.equal(component.$refs.results.innerHTML, 'latest results');
    assert.deepEqual(history, ['https://shop.test/shop?category=3']);
});

test('failed filtering preserves results, and retry can recover the same URL', async () => {
    const { component, requests, complete } = setup();
    const attempt = component.load('https://shop.test/shop?category=2');
    requests[0].reject(new Error('Offline')); await attempt;
    assert.equal(component.failed, true);
    assert.equal(component.$refs.results.innerHTML, 'results');
    const retry = component.load('https://shop.test/shop?category=2', true, true);
    complete(1, 'new controls', 'new results'); await retry;
    assert.equal(component.failed, false);
    assert.equal(component.loading, false);
    assert.equal(component.$refs.results.innerHTML, 'new results');
});

test('an in-progress search preserves its current text and selection across filter replacement', async () => {
    const { component, complete } = setup();
    const input = { name: 'q', tagName: 'INPUT', value: 'camera', selectionStart: 3, selectionEnd: 4 };
    const replacement = { name: 'q', setSelectionRange(start, end) { this.selection = [start, end]; }, focus() { this.focused = true; } };
    document.activeElement = input;
    component.$refs.controls.contains = active => active === input;
    component.$refs.controls.querySelectorAll = selector => selector === '[name]' ? [replacement] : [];
    const attempt = component.load('https://shop.test/shop?q=cam');
    complete(0, 'new controls', 'new results'); await attempt;
    assert.equal(replacement.value, 'camera');
    assert.deepEqual(replacement.selection, [3, 4]);
    assert.equal(replacement.focused, true);
});
