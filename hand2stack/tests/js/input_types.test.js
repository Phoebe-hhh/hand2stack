// This file is part of Moodle - http://moodle.org/.
// SPDX-License-Identifier: GPL-3.0-or-later

const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');

const pluginRoot = path.resolve(__dirname, '../..');
const source = require('./amd_source');
const hook = fs.readFileSync(path.join(pluginRoot, 'classes/local/hook_callbacks.php'), 'utf8');
const mathpix = fs.readFileSync(path.join(pluginRoot, 'classes/ocr/provider/mathpix.php'), 'utf8');

// A declaration from the AMD modules: up to its first top-level semicolon.
const constSource = name => {
    const start = source.indexOf(`const ${name} = `);
    assert.ok(start >= 0, `${name} not found in amd/src`);
    let depth = 0;
    for (let i = start; i < source.length; i++) {
        if ('([{'.includes(source[i])) depth++;
        if (')]}'.includes(source[i])) depth--;
        if (source[i] === ';' && depth === 0) return source.slice(start, i + 1);
    }
    assert.fail(`could not find end of ${name}`);
};

const isSupportedAnswerBox = (0, eval)(`(function() {
    ${constSource('SUPPORTED_INPUT_TYPES')}
    ${constSource('isSupportedAnswerBox')}
    return isSupportedAnswerBox;
})()`);

const isEditableAnswerBox = (0, eval)(`(function() {
    ${constSource('isEditableAnswerBox')}
    return isEditableAnswerBox;
})()`);

// The attributes STACK 4.13 renders for each input type.
const box = (tagName, type, stackInputType) => ({tagName, type, dataset: {stackInputType}});

test('typed STACK inputs receive capture buttons', () => {
    for (const type of ['algebraic', 'numerical', 'units', 'string']) {
        assert.equal(isSupportedAnswerBox(box('INPUT', 'text', type)), true, type);
    }
    for (const type of ['textarea', 'equiv', 'notes', 'freetext']) {
        assert.equal(isSupportedAnswerBox(box('TEXTAREA', undefined, type)), true, type);
    }
});

test('choice and matrix inputs are never treated as answer boxes', () => {
    // Overwriting a radio or checkbox value would change the submitted choice key.
    assert.equal(isSupportedAnswerBox(box('INPUT', 'radio', 'radio')), false);
    assert.equal(isSupportedAnswerBox(box('INPUT', 'checkbox', 'checkbox')), false);
    assert.equal(isSupportedAnswerBox(box('SELECT', undefined, 'dropdown')), false);
    // Every matrix cell carries data-stack-input-type="matrix".
    assert.equal(isSupportedAnswerBox(box('INPUT', 'text', 'matrix')), false);
    assert.equal(isSupportedAnswerBox(box('INPUT', 'text', 'varmatrix')), false);
    assert.equal(isSupportedAnswerBox(box('INPUT', 'text', 'singlechar')), false);
    assert.equal(isSupportedAnswerBox(box('INPUT', 'hidden', 'algebraic')), false);
});

test('read-only and disabled answer boxes receive no capture buttons', () => {
    // A review page, or an answer locked after Check, would show an inserted
    // value that is never submitted.
    assert.equal(isEditableAnswerBox({readOnly: false, disabled: false}), true);
    assert.equal(isEditableAnswerBox({readOnly: true, disabled: false}), false);
    assert.equal(isEditableAnswerBox({readOnly: false, disabled: true}), false);
    assert.match(constSource('findAnswerBoxes'), /isEditableAnswerBox\(input\)/);
});

test('Mathpix requests go through Moodle\'s HTTP client, so the site proxy applies', () => {
    assert.doesNotMatch(mathpix, /curl_init\(/);
    assert.match(mathpix, /new \\curl\(\)/);
    assert.equal((mathpix.match(/self::post\(self::(STROKES_)?ENDPOINT/g) || []).length, 2);
});

test('the plugin loads on the Moodle 4.x question preview page', () => {
    assert.match(hook, /'\/question\/bank\/previewquestion\/preview\.php'/);
    assert.doesNotMatch(hook, /'\/question\/preview\.php'/);
});

test('Mathpix is asked not to keep learner images for training', () => {
    const optOuts = mathpix.match(/'metadata' => \['improve_mathpix' => false\]/g) || [];
    assert.equal(optOuts.length, 2, 'both the image and the strokes request opt out');
});

test('each recognition event names the backend that produced it', () => {
    const resultView = fs.readFileSync(path.join(pluginRoot, 'amd/src/ui/result_view.js'), 'utf8');
    assert.match(resultView, /recognizer: recognition\.recognizer \|\| null/);
    for (const file of ['amd/src/ui/attach_button.js', 'amd/src/ui/handwriting_panel.js']) {
        const source = fs.readFileSync(path.join(pluginRoot, file), 'utf8');
        assert.match(source, /_hand2stackRecognition = \{[^}]*recognizer: result\.recognizer \|\| null\}/);
    }
    for (const file of ['recognize.php', 'strokes.php', 'mobile_upload.php']) {
        const source = fs.readFileSync(path.join(pluginRoot, file), 'utf8');
        assert.match(source, /'recognizer' => \$recognizer->name\(\)/);
    }
});

test('Claude requests also go through Moodle\'s HTTP client', () => {
    const claude = fs.readFileSync(path.join(pluginRoot, 'classes/ocr/provider/claude.php'), 'utf8');
    assert.doesNotMatch(claude, /curl_init\(/);
    assert.match(claude, /new \\curl\(\)/);
    assert.match(claude, /'x-api-key: ' \. \$apikey/);
});

test('DeepSeek requests also go through Moodle\'s HTTP client', () => {
    const deepseek = fs.readFileSync(path.join(pluginRoot, 'classes/ocr/provider/deepseek.php'), 'utf8');
    assert.doesNotMatch(deepseek, /curl_init\(/);
    assert.match(deepseek, /new \\curl\(\)/);
    assert.match(deepseek, /'Authorization: Bearer ' \. \$apikey/);
});

test('OpenAI and Gemini requests also go through Moodle\'s HTTP client', () => {
    const openai = fs.readFileSync(path.join(pluginRoot, 'classes/ocr/provider/openai.php'), 'utf8');
    assert.doesNotMatch(openai, /curl_init\(/);
    assert.match(openai, /new \\curl\(\)/);
    assert.match(openai, /'Authorization: Bearer ' \. \$apikey/);
    // No server-side state for learners' images.
    assert.match(openai, /'store' => false/);
    const gemini = fs.readFileSync(path.join(pluginRoot, 'classes/ocr/provider/gemini.php'), 'utf8');
    assert.doesNotMatch(gemini, /curl_init\(/);
    assert.match(gemini, /new \\curl\(\)/);
    // The key travels in a header, never in the URL, where logs would keep it.
    assert.match(gemini, /'x-goog-api-key: ' \. \$apikey/);
    assert.doesNotMatch(gemini, /\?key=/);
});

test('the custom backend goes through Moodle\'s HTTP client and its security checks', () => {
    const custom = fs.readFileSync(path.join(pluginRoot, 'classes/ocr/provider/custom.php'), 'utf8');
    assert.doesNotMatch(custom, /curl_init\(/);
    assert.match(custom, /new \\curl\(\)/);
    assert.match(custom, /get_security\(\)->url_is_blocked\(self::url\(\)\)/);
});

test('every error a recognition backend can raise reaches the learner, not a generic failure', () => {
    // api_response replaces any code missing from SAFE_ERROR_CODES with "requestfailed".
    const apiResponse = fs.readFileSync(path.join(pluginRoot, 'classes/local/api_response.php'), 'utf8');
    const safe = apiResponse.match(/SAFE_ERROR_CODES = \[([\s\S]*?)\];/)[1];
    const ocrDir = path.join(pluginRoot, 'classes/ocr');
    const files = fs.readdirSync(ocrDir).filter(name => name.endsWith('.php')).map(name => path.join(ocrDir, name))
        .concat(fs.readdirSync(path.join(ocrDir, 'provider')).map(name => path.join(ocrDir, 'provider', name)));
    const codes = new Set();
    for (const file of files) {
        for (const match of fs.readFileSync(file, 'utf8').matchAll(/moodle_exception\('([a-z]+)', 'local_hand2stack'/g)) {
            codes.add(match[1]);
        }
    }
    assert.ok(codes.has('clauderefused') && codes.has('deepseekrefused') && codes.has('gdrequired'));
    for (const code of codes) {
        assert.match(safe, new RegExp(`'${code}'`), `${code} is not in SAFE_ERROR_CODES`);
    }
});
