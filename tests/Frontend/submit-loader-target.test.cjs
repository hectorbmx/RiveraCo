const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

const source = fs.readFileSync('resources/js/app.js', 'utf8');
const start = source.lastIndexOf("document.addEventListener('submit', (event) => {");
const listener = source.slice(start);

function simulate(formTarget, submitterTarget, cancelled = false) {
    let handler;
    let shown = 0;
    class Form {
        constructor() { this.dataset = {}; }
        getAttribute(name) { return name === 'method' ? 'POST' : name === 'target' ? formTarget : null; }
        querySelectorAll() { return []; }
    }
    const context = {
        HTMLFormElement: Form,
        document: { addEventListener: (_, callback) => { handler = callback; } },
        window: { setTimeout: (callback) => callback() },
        showGlobalSubmitLoader: () => { shown++; },
    };
    vm.runInNewContext(listener, context);
    handler({ target: new Form(), submitter: submitterTarget === null ? null : { getAttribute: () => submitterTarget }, defaultPrevented: cancelled });
    return shown;
}

test('solo muestra carga cuando el formulario navega en la pestaña actual', () => {
    assert.equal(simulate(null, '_blank'), 0);
    assert.equal(simulate('_blank', null), 0);
    assert.equal(simulate('_blank', '_self'), 1);
    assert.equal(simulate(null, null), 1);
    assert.equal(simulate(null, null, true), 0);
});
