// This file is part of Moodle - http://moodle.org/
// SPDX-License-Identifier: GPL-3.0-or-later

// The progress shown while a recognition request runs.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');
const vm = require('node:vm');

const root = path.resolve(__dirname, '../../amd/src');

// Elements just real enough for the widget: text, attributes, children, clicks.
const element = () => {
    const node = {
        children: [], attributes: {}, listeners: {}, className: '', type: '', parent: null,
        _text: '',
        get textContent() {
            return node._text + node.children.map(child => child.textContent).join('');
        },
        set textContent(value) {
            node.children.forEach(child => {
                child.parent = null;
            });
            node.children = [];
            node._text = String(value);
        },
        setAttribute: (name, value) => {
            node.attributes[name] = value;
        },
        append: (...children) => children.forEach(child => node.appendChild(child)),
        appendChild: child => {
            child.parent = node;
            node.children.push(child);
        },
        remove: () => {
            if (!node.parent) return;
            node.parent.children = node.parent.children.filter(child => child !== node);
            node.parent = null;
        },
        addEventListener: (name, listener) => {
            node.listeners[name] = listener;
        },
        click: () => node.listeners.click && node.listeners.click()
    };
    return node;
};

const load = (config = {}) => {
    let now = 0;
    const timers = [];
    const window = {
        setInterval: (callback, ms) => timers.push({callback, ms, every: true, at: now + ms}),
        setTimeout: (callback, ms) => timers.push({callback, ms, every: false, at: now + ms}),
        clearInterval: id => {
            timers[id - 1] = null;
        },
        clearTimeout: id => {
            timers[id - 1] = null;
        }
    };
    const advance = ms => {
        const until = now + ms;
        for (;;) {
            const due = timers.map((timer, index) => ({timer, index}))
                .filter(({timer}) => timer && timer.at <= until)
                .sort((a, b) => a.timer.at - b.timer.at)[0];
            if (!due) break;
            now = due.timer.at;
            if (due.timer.every) {
                due.timer.at += due.timer.ms;
            } else {
                timers[due.index] = null;
            }
            due.timer.callback();
        }
        now = until;
    };
    let made;
    vm.runInNewContext(fs.readFileSync(path.join(root, 'ui/request_progress.js'), 'utf8'), {
        define: (deps, factory) => {
            made = factory({config: Object.assign({
                uploading: 'Recognizing...',
                uploadingimage: 'Uploading image...',
                elapsedseconds: '{$a} s',
                recognitionslow: 'Slow.',
                cancelrecognition: 'Cancel',
                recognitioncancelled: 'Recognition cancelled.',
                recognitiontimedout: 'Timed out.',
                recognitionTimeout: 40
            }, config)});
        },
        document: {createElement: element},
        window,
        Date: {now: () => now},
        AbortController
    });
    return {Progress: made, advance, timers};
};

const cancelButton = host => host.children[0].children.find(child => child.type === 'button');

test('the progress gives api.js the option names it reads', () => {
    const {Progress} = load();
    const progress = Progress.startRequestProgress(element());
    assert.equal(typeof progress.onUploaded, 'function');
    assert.equal(typeof progress.onUploadProgress, 'function');
    assert.ok(progress.signal);
    const api = fs.readFileSync(path.join(root, 'core/api.js'), 'utf8');
    assert.match(api, /const \{signal, onUploadProgress, onUploaded\} = options;/);
});

test('it shows the upload, then recognition, the seconds so far and a note once slow', () => {
    const {Progress, advance} = load();
    const host = element();
    const progress = Progress.startRequestProgress(host);
    assert.match(host.textContent, /^Uploading image\.\.\.0 s/);
    progress.onUploadProgress(0.5);
    assert.match(host.textContent, /^Uploading image\.\.\. 50%/);
    progress.onUploaded();
    advance(3000);
    assert.match(host.textContent, /^Recognizing\.\.\.3 sCancel$/);
    advance(Progress.SLOW_AFTER_MS);
    assert.match(host.textContent, /Slow\.$/);
    progress.finish();
    assert.equal(host.textContent, '');
});

test('it gives up after the backend limit plus a margin, counted from the end of the upload', () => {
    const {Progress, advance} = load({recognitionTimeout: 40});
    const progress = Progress.startRequestProgress(element());
    advance(200000);
    assert.equal(progress.signal.aborted, false, 'no limit while the image is still uploading');
    progress.onUploaded();
    advance((40 + Progress.TIMEOUT_MARGIN_SECONDS) * 1000 - 1);
    assert.equal(progress.signal.aborted, false);
    advance(1);
    assert.equal(progress.signal.aborted, true);
    const error = progress.failure(new Error('aborted'));
    assert.equal(error.code, 'client_timeout');
    assert.equal(error.message, 'Timed out.');
    assert.equal(error.cancelled, undefined);
});

test('Cancel aborts the request and is reported as cancelled, not as a failure', () => {
    const {Progress} = load();
    const host = element();
    const progress = Progress.startRequestProgress(host);
    cancelButton(host).click();
    assert.equal(progress.signal.aborted, true);
    const error = progress.failure(new Error('aborted'));
    assert.equal(error.code, 'cancelled');
    assert.equal(error.cancelled, true);
    assert.equal(error.message, 'Recognition cancelled.');
});

test('an error from the server is passed on unchanged', () => {
    const {Progress} = load();
    const progress = Progress.startRequestProgress(element());
    const thrown = new Error('HTTP 500');
    assert.equal(progress.failure(thrown), thrown);
});
