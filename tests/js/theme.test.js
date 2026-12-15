import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import { runInNewContext } from 'node:vm';

const layout = name => readFileSync(new URL(
    '../../resources/views/layouts/' + name + '.blade.php', import.meta.url
), 'utf8');
const script = layout('theme').match(/<script>([\s\S]*?)<\/script>/)[1];

function load(localStorage, events = {}, classes = new Set()) {
    const window = { addEventListener(name, handler) { events[name] = handler; } };
    const classList = {
        contains: name => classes.has(name),
        toggle: (name, enabled) => enabled ? classes.add(name) : classes.delete(name),
    };
    const document = { documentElement: { classList } };
    runInNewContext(script, { window, document, localStorage });
    return window.riveraTheme;
}

test('print uses light styles and restores the latest selection without saving', () => {
    const events = {};
    const classes = new Set();
    let writes = 0;
    const theme = load({ getItem: () => 'dark', setItem: () => writes++ }, events, classes);
    assert.ok(classes.has('dark'));
    events.beforeprint();
    assert.equal(classes.has('dark'), false);
    assert.equal(theme.current, 'dark');
    events.afterprint();
    assert.ok(classes.has('dark'));
    events.beforeprint();
    events.storage({ key: 'rivera.theme', newValue: 'light' });
    events.afterprint();
    assert.equal(classes.has('dark'), false);
    assert.equal(writes, 0);
});

test('embedded documents follow preference changes without writing them back', () => {
    const events = {};
    const theme = load({ getItem: () => 'light' }, events);
    events.storage({ key: 'rivera.theme', newValue: 'dark' });
    assert.equal(theme.current, 'dark');
    events.storage({ key: 'other', newValue: 'light' });
    assert.equal(theme.current, 'dark');
    events.storage({ key: null, newValue: null });
    assert.equal(theme.current, 'light');
});

test('shared layouts initialize the theme before styles and Vite', () => {
    for (const name of ['admin', 'app', 'guest', 'embed']) {
        const head = layout(name).split('</head>')[0];
        const index = head.indexOf("@include('layouts.theme')");
        assert.ok(index >= 0 && index < head.search(/@vite|<link|<style/), name);
    }
});

test('light is the default, only valid selections persist across page loads', () => {
    const prefs = new Map();
    const storage = { getItem: key => prefs.get(key), setItem: (k, v) => prefs.set(k, v) };
    assert.equal(load(storage).current, 'light');
    prefs.set('rivera.theme', 'unknown');
    const theme = load(storage);
    assert.equal(theme.current, 'light');
    theme.set('dark');
    assert.equal(theme.current, 'dark');
    theme.set('unknown');
    assert.equal(load(storage).current, 'dark');
    theme.set('light');
    assert.equal(load(storage).current, 'light');
});

test('blocked storage still allows changing the current page', () => {
    const denied = () => { throw new Error('Storage disabled'); };
    const theme = load({ getItem: denied, setItem: denied });
    assert.equal(theme.current, 'light');
    theme.set('dark');
    assert.equal(theme.current, 'dark');
});

test('both navigation bars toggle the stored preference and expose the pressed state', () => {
    for (const name of ['admin', 'navigation']) {
        assert.equal(layout(name).split("@include('layouts.theme-toggle')").length, 2);
    }
    const button = layout('theme-toggle');
    assert.match(button, /type="button"/);
    assert.match(button, /aria-label="Modo oscuro"/);
    const attribute = name => button.match(new RegExp(name + '="([^"]+)"'))[1];
    const prefs = new Map();
    const storage = { getItem: key => prefs.get(key), setItem: (k, v) => prefs.set(k, v) };
    for (const target of ['dark', 'light']) {
        const window = { riveraTheme: load(storage) };
        const state = runInNewContext('(' + attribute('x-data') + ')', { window });
        const scope = { window, ...state };
        runInNewContext(attribute('@click'), scope);
        assert.equal(runInNewContext(attribute(':aria-pressed'), scope), target === 'dark');
        assert.equal(window.riveraTheme.current, target);
        assert.equal(load(storage).current, target);
    }
});
