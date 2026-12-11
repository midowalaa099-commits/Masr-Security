import test from 'node:test';
import assert from 'node:assert/strict';
import { chipScroller, categoryMenu } from '../../resources/js/store-navigation.js';

function browser() {
    const observers = [], events = new Map();
    globalThis.ResizeObserver = class {
        constructor(callback) { this.callback = callback; observers.push(this); }
        observe() {}
        disconnect() { this.disconnected = true; }
    };
    globalThis.requestAnimationFrame = callback => { callback(); return 1; };
    globalThis.cancelAnimationFrame = () => {};
    globalThis.window = {
        innerHeight: 600, matchMedia: () => ({ matches: true }),
        addEventListener: (key, callback) => events.set(key, callback),
        removeEventListener: key => events.delete(key),
    };
    return { observers, events };
}

function row(direction = 'ltr', savedOffset = 0) {
    const viewport = {
        clientWidth: 200, scrollWidth: 800, scrollLeft: 0,
        dataset: { chipDirection: direction, chipOffset: savedOffset },
        scrollTo({ left }) { this.scrollLeft = left; },
    };
    const component = chipScroller();
    component.$refs = { viewport, track: {} };
    component.$nextTick = callback => callback();
    component.init();
    return { viewport, component };
}

test('LTR arrows move within the row and report both boundaries', () => {
    browser();
    const { viewport, component } = row();
    assert.equal(component.canLeft, false);
    assert.equal(component.canRight, true);
    component.move(1); component.update();
    assert.equal(viewport.scrollLeft, 140);
    assert.equal(component.canLeft, true);
    component.restore(10000);
    assert.equal(viewport.scrollLeft, 600);
    assert.equal(component.canRight, false);
    component.move(1);
    assert.equal(viewport.scrollLeft, 600);
});

test('Arabic starts at the right and physical left/right controls stay consistent', () => {
    browser();
    const { viewport, component } = row('rtl');
    assert.equal(viewport.scrollLeft, 600);
    assert.equal(component.canLeft, true);
    assert.equal(component.canRight, false);
    component.move(-1); component.update();
    assert.equal(viewport.scrollLeft, 460);
    assert.equal(component.canRight, true);
    component.restore(-50);
    assert.equal(viewport.scrollLeft, 600);
});

test('replacement rows restore the saved logical position after filtering', () => {
    browser();
    const { viewport } = row('rtl', 140);
    assert.equal(viewport.scrollLeft, 460);
    const replacement = row('ltr', 140);
    assert.equal(replacement.viewport.scrollLeft, 140);
});

test('row resizing clamps its saved position and disposes observers', () => {
    const { observers } = browser();
    const { viewport, component } = row('rtl');
    component.restore(400);
    viewport.clientWidth = 750; observers[0].callback();
    assert.equal(viewport.scrollLeft, 0);
    assert.equal(component.canLeft, false);
    assert.equal(component.canRight, true);
    viewport.clientWidth = 900; observers[0].callback();
    assert.equal(viewport.scrollLeft, 0);
    assert.equal(component.canRight, false);
    component.destroy();
    assert.equal(observers[0].disconnected, true);
});

test('category menu fits the viewport, responds to resizing and restores focus', () => {
    const { observers, events } = browser();
    const component = categoryMenu();
    let focused = false;
    component.$root = { closest: () => ({}), contains: () => false };
    component.$refs = {
        trigger: { focus: () => { focused = true; } },
        panel: { getBoundingClientRect: () => ({ top: 140 }), querySelector: () => null },
    };
    component.$nextTick = callback => callback();
    component.init(); component.show();
    assert.equal(component.maxHeight, 444);
    window.innerHeight = 350; events.get('resize')();
    assert.equal(component.maxHeight, 194);
    component.close(true);
    assert.equal(component.open, false);
    assert.equal(focused, true);
    component.destroy();
    assert.equal(events.size, 0);
    assert.equal(observers[0].disconnected, true);
});
