// This file is part of Moodle - http://moodle.org/.
// SPDX-License-Identifier: GPL-3.0-or-later

const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const test = require('node:test');

const pluginRoot = path.resolve(__dirname, '../..');
const source = require('./amd_source');
// Each review mode lays the panel out in its own module.
const moduleSource = name => fs.readFileSync(path.join(pluginRoot, 'amd/src', name + '.js'), 'utf8');
const freeTextView = moduleSource('modes/freetext/view');
const linesView = moduleSource('modes/lines/view');
const hook = fs.readFileSync(path.join(pluginRoot, 'classes/local/hook_callbacks.php'), 'utf8');
// A language string the page preloads for the browser (strings_for_js).
const hookString = key => new RegExp(`strings_for_js\\(\\[[^\\]]*'${key}'`);
const endpoints = [
    'recognize.php', 'strokes.php', 'convert.php',
    'session_create.php', 'session_result.php', 'mobile_upload.php'
].map(file => fs.readFileSync(path.join(pluginRoot, file), 'utf8'));
const scheduledTasks = fs.readFileSync(path.join(pluginRoot, 'db/tasks.php'), 'utf8');
const cleanupTask = fs.readFileSync(path.join(pluginRoot, 'classes/task/cleanup_sessions.php'), 'utf8');
const convertEndpoint = fs.readFileSync(path.join(pluginRoot, 'convert.php'), 'utf8');
const apiResponse = fs.readFileSync(path.join(pluginRoot, 'classes/local/api_response.php'), 'utf8');
const limiter = fs.readFileSync(path.join(pluginRoot, 'classes/local/request_limiter.php'), 'utf8');
const mobilePage = fs.readFileSync(path.join(pluginRoot, 'mobile.php'), 'utf8');
const mobileUpload = fs.readFileSync(path.join(pluginRoot, 'mobile_upload.php'), 'utf8');
const sessionResult = fs.readFileSync(path.join(pluginRoot, 'session_result.php'), 'utf8');
const installXml = fs.readFileSync(path.join(pluginRoot, 'db/install.xml'), 'utf8');
const versionPhp = fs.readFileSync(path.join(pluginRoot, 'version.php'), 'utf8');
const installPhp = fs.readFileSync(path.join(pluginRoot, 'db/install.php'), 'utf8');
const anchorsEndpoint = fs.readFileSync(path.join(pluginRoot, 'anchors.php'), 'utf8');
const releaseWorkflow = fs.readFileSync(path.resolve(pluginRoot, '../.github/workflows/release.yml'), 'utf8');

test('the public and Moodle component identity is Hand2STACK', () => {
    assert.match(versionPhp, /\$plugin->component = 'local_hand2stack'/);
    assert.match(source, /\/local\/hand2stack\//);
    assert.match(hook, /local_hand2stack\/main/);
    assert.match(installXml, /TABLE NAME="local_hand2stack_sess"/);
    assert.ok(fs.existsSync(path.join(pluginRoot, 'lang/en/local_hand2stack.php')));
    assert.ok(fs.existsSync(path.join(pluginRoot, 'lang/ja/local_hand2stack.php')));
});

test('new installs copy settings from the legacy component', () => {
    assert.match(installPhp, /get_config\('local_stackinputhelper', \$name\)/);
    assert.match(installPhp, /set_config\(\$name, \$legacyvalue, 'local_hand2stack'\)/);
});

test('mobile QR generation does not use a third-party QR service', () => {
    assert.doesNotMatch(source, /api\.qrserver\.com|create-qr-code/);
    assert.match(source, /buildQrDataUrl/);
});

test('fallback endpoints respect Moodle installations in a subdirectory', () => {
    assert.match(source, /M\.cfg\.wwwroot/);
    assert.doesNotMatch(source, /window\.location\.origin \+ '\/local\/hand2stack\/'/);
});

test('image upload stays separate while phones and tablets use the camera button', () => {
    assert.match(source, /fileInput\.accept = 'image\/\*'/);
    assert.match(source, /const fileInput = createHiddenFileInput\(false\)/);
    assert.match(source, /const isMobileOrTablet = isIPadWebKit/);
    assert.match(source, /Android\|Mobile\|Tablet/);
    assert.match(source, /const cameraInput = isMobileOrTablet \? createHiddenFileInput\(true\) : null/);
    assert.match(source, /if \(capture\) fileInput\.setAttribute\('capture', 'environment'\)/);
    assert.match(source, /if \(cameraInput\)[\s\S]*selectInputMode\('camera'\)/);
});

test('result refresh aborts old document-level selection listeners', () => {
    const abortPosition = source.indexOf('panel._selectionAbortController.abort()');
    const replacementPosition = source.indexOf('panel._selectionAbortController = new AbortController()');
    assert.ok(abortPosition >= 0);
    assert.ok(replacementPosition > abortPosition);
    assert.match(source, /signal:\s*panel\._selectionAbortController\.signal/);
});

test('partial drag state blocks same-line whole-answer overwrite', () => {
    assert.match(source, /panel\._partialSelection\s*=\s*\{lineIndex, value: fallback\}/);
    assert.match(source, /panel\._partialSelection\.lineIndex === index/);
    assert.match(source, /isPartial && stack === fullLineStack/);
});

test('free-text inputs preserve multiline AsciiMath instead of selecting one answer line', () => {
    assert.match(source, /dataset\.stackInputType[\s\S]*=== 'freetext'/);
    assert.match(source, /formatFreeTextWorking\(recognizedText, rawAscii, rawLatex, stackResult, lines\)/);
    assert.match(source, /result\.freetext \|\| result\.raw_text/);
    assert.match(source, /return '`\\n' \+ working \+ '\\n`'/);
    assert.match(freeTextView, /panel\._options\.style\.display = 'none'/);
    assert.match(linesView, /panel\._options\.style\.display = 'grid'/);
    assert.match(freeTextView, /panel\._stackTextarea\.rows = 14;/);
    assert.match(linesView, /panel\._stackTextarea\.rows = 1;/);
});

test('free-text edits are visually distinguished without changing submitted text', () => {
    assert.match(source, /const createChangeHighlighter = textarea =>/);
    assert.match(source, /Array\(newSuffix - prefix\)\.fill\(true\)/);
    assert.match(source, /span\.style\.color = '#0b63ce'/);
    assert.doesNotMatch(source, /span\.style\.fontWeight/);
    assert.match(source, /panel\._changeHighlighter\.reset\(recognizedWorking\)/);
    assert.match(source, /answerBox\.value = panel\._stackTextarea\.value/);
    assert.match(source, /answerBox\.dispatchEvent\(new Event\('input'/);
});

test('the review panel and its source image survive the reload after a submit', () => {
    assert.match(source, /SAVED_RESULT_PREFIX = 'hand2stack:result:'/);
    assert.match(source, /if \(!restore\) \{\n\s+\/\/ Only the Free-text panel shows the source image\./);
    assert.match(source, /canvas\.toDataURL\('image\/jpeg', 0\.85\)/);
    // A restored panel shows the working and marks corrections against the recognition.
    assert.match(source, /panel\._stackTextarea\.value = working;\n\s+panel\._changeHighlighter\.compare\(recognizedWorking, working\);/);
    // A restored panel keeps the process input bound only if it was inserted from.
    assert.match(linesView, /if \(restore\) \{\s*const processInput = findProcessInput\(answerBox\);/);
    assert.match(source, /savedResult\.sourceUrl \|\| '', \{restore: true, savedWorking: savedResult\.working\}\)/);
    // A plain reload brings back an older saved answer; the newer working wins.
    assert.match(source, /saveFreeTextWorking\(answerBox, panel\._stackTextarea\.value\)/);
    assert.match(source, /if \(unsubmitted\) setBackgroundValue\(answerBox, working\);/);
});

test('fixed interface text comes from the language pack', () => {
    for (const key of ['textline', 'mobilescantip', 'mobilesessionnotcreated']) {
        assert.match(hook, hookString(key));
    }
    assert.match(source, /\? \(config\.textline \|\| 'text'\)/);
    assert.match(source, /tip\.textContent = config\.mobilescantip \|\|/);
    assert.match(source, /status\.textContent = config\.mobilesessionnotcreated \|\|/);
});

test('a Free-text panel without a source image has no empty Original work column', () => {
    assert.match(freeTextView, /panel\._candidateColumn\.style\.display = !sourceUrl \? 'none' : 'block';/);
    assert.match(freeTextView, /panel\._sourceTitle\.style\.display = sourceUrl \? 'block' : 'none';/);
    assert.match(linesView, /panel\._candidateColumn\.style\.display = 'block';/);
    assert.match(linesView, /panel\._sourceTitle\.style\.display = 'none';/);
});

test('a locked Free-text answer shows only its original image', () => {
    assert.match(hook, /'\/mod\/quiz\/review\.php'/);
    assert.match(source, /isFreeTextInput\(input\) && !isEditableAnswerBox\(input\)/);
    assert.match(source, /lockedBoxes\.forEach\(showSavedSourceImage\);/);
    // A page with only locked answers is expected, not worth a warning.
    assert.doesNotMatch(moduleSource('main'), /console\.warn\(config\.nofieldfound/);
});

test('free-text mode is configured with localized review labels', () => {
    assert.match(hook, hookString('recognizedworking'));
    assert.match(hook, hookString('originalwork'));
    assert.match(hook, hookString('zoomin'));
    assert.match(hook, hookString('zoomout'));
    assert.match(source, /answerBox\.style\.display = 'none'/);
    assert.match(freeTextView, /panel\._actionButtons\.style\.display = 'none'/);
    assert.match(linesView, /panel\._actionButtons\.style\.display = 'flex'/);
    assert.match(source, /setAnswerValue\(answerBox, panel\._stackTextarea\.value\)/);
    assert.match(source, /config\.confirmrecognition \|\| 'Review recognized content'/);
    assert.match(source, /config\.recognizedfullanswer \|\| 'Complete recognized answer · editable'/);
    assert.match(freeTextView, /panel\._freeTextHelp\.style\.display = 'block'/);
    assert.match(linesView, /panel\._freeTextHelp\.style\.display = 'none'/);
});

test('quiz content is widened for side-by-side free-text review only', () => {
    assert.match(source, /document\.querySelector\('\.main-inner'\)/);
    assert.match(source, /document\.body\.id === 'page-mod-quiz-attempt'/);
    assert.match(source, /document\.body\.id === 'page-question-bank-previewquestion-preview'/);
    assert.match(source, /mainContent\.style\.maxWidth = '1200px'/);
});

test('recognized lines have editable ASCII with independent selection and reset', () => {
    assert.match(source, /originalAscii:/);
    assert.match(source, /line\.edited = line\.ascii !== line\.originalAscii/);
    assert.match(source, /updateEditedControls\(\);\s*updateSelectedPreview\(\);\s*window\.clearTimeout\(line\._editTimer\)/);
    assert.match(source, /window\.setTimeout\(\(\) => \{\s*refreshCandidateLine\(index\);\s*\}, 250\)/);
    assert.match(source, /line\.ascii = line\.originalAscii/);
    assert.match(source, /selectedIndex = index;[\s\S]*updateSelectedPreview\(\)/);
    assert.doesNotMatch(source, /field\.addEventListener\('input'[\s\S]{0,500}selectedIndex = index/);
    assert.doesNotMatch(source, /window\.setTimeout\(\(\) => \{\s*renderFormatRows\(\)/);
    assert.match(source, /field\.value = line\.ascii;[\s\S]*field\.focus\(\)/);
});

test('single-line STACK answer inputs are compact', () => {
    assert.match(source, /answerBox\.tagName === 'INPUT'/);
    assert.match(source, /answerBox\.style\.width = 'min\(260px, 45vw\)'/);
});

test('conversion review distinguishes editable OCR from read-only STACK output', () => {
    assert.match(source, /config\.convertedstack \|\| 'Converted for STACK:'/);
    assert.match(freeTextView, /panel\._stackTextarea\.readOnly = false/);
    assert.match(linesView, /panel\._stackTextarea\.readOnly = true/);
    assert.match(source, /let defaultIndex = Math\.max\(0, resultLines\.length - 1\)/);
    assert.match(source, /index === defaultIndex && resultLines\.length > 1/);
    assert.match(source, /stack\.replace\(\/\\b\(\[A-Za-z\]\)\\\(\/g, '\$1\*\('/);
    assert.match(hook, hookString('convertedstack'));
});

test('free-text review does not show a redundant candidate summary', () => {
    assert.match(source, /normalized: String\(line\.normalized/);
    assert.match(source, /relation: line\.relation/);
    // The always-hidden candidate summary, append hint, insert-at-cursor
    // button and raw textarea were removed rather than kept hidden.
    assert.doesNotMatch(source, /candidateSummary|appendHint|insertBtn|rawTextarea/);
    assert.doesNotMatch(source, /line\.relation === 'approximate'/);
});

test('algebraic review uses a responsive candidate-and-single-editor layout', () => {
    assert.match(source, /reviewGrid\.style\.display = 'grid'/);
    assert.match(source, /candidateColumn\.append\(title, instruction, options, sourceTitle, sourceViewer\)/);
    assert.match(source, /reviewGrid\.append\(candidateColumn, recognizedColumn\)/);
    assert.match(source, /recognizedColumn\.append\(editableHeader, formatRows, convertedColumn, actionButtons, requestStatus\)/);
    assert.match(source, /panel\.style\.width = 'auto'[\s\S]*panel\.style\.maxWidth = '100%'/);
    assert.match(source, /panel\._freeTextMode[\s\S]*\? !isMobileOrTablet[\s\S]*width >= 820/);
    assert.match(source, /reviewGrid\.style\.gridTemplateColumns = useColumns[\s\S]*'minmax\(0, 1fr\) minmax\(0, 1fr\)'/);
    assert.match(source, /candidateColumn\.style\.overflow = 'hidden'/);
    assert.match(source, /container\.style\.overflowX = 'auto'/);
    assert.match(source, /new ResizeObserver\(updateReviewLayout\)/);
    assert.match(freeTextView, /panel\._sourceViewer\.style\.display = sourceUrl \? 'block' : 'none'/);
    assert.match(linesView, /panel\._sourceViewer\.style\.display = 'none'/);
    assert.match(linesView, /getSelectedIndex: \(\) => selectedIndex/);
    assert.match(source, /const index = getSelectedIndex\(\)[\s\S]*const line = resultLines\[index\][\s\S]*panel\._formatRows\.appendChild\(row\)/);
    assert.doesNotMatch(source, /resultLines\.forEach\(\(line, index\) => \{[\s\S]*panel\._formatRows\.appendChild\(row\)/);
    assert.doesNotMatch(source, /field\.addEventListener\('focus', \(\) => panel\._activateLine/);
    assert.match(source, /convertedColumn\.style\.display = 'none'/);
    // Both modes show the converted value; line-by-line it is read-only.
    assert.match(source, /panel\._convertedColumn\.style\.display = 'block';/);
    assert.match(linesView, /panel\._stackTextarea\.readOnly = true;/);
    assert.match(source, /wrapper\.style\.minHeight = '38px'/);
    assert.match(source, /wrapper\.style\.borderRadius = '3px'/);
    assert.match(source, /selectionMarker\.style\.height = '38px'/);
    assert.match(source, /field\.style\.height = '38px'/);
    assert.match(freeTextView, /panel\._stackTextarea\.style\.height = '';/);
    assert.match(linesView, /panel\._stackTextarea\.style\.height = '38px'/);
    assert.match(source, /body\.style\.display = 'flex'/);
    assert.match(source, /line\._status\.textContent = statuses\.join\(' · '\)/);
    assert.match(source, /const synchronizedContent = createLineContent\(panel, synchronizedLine\)/);
    assert.match(source, /typesetMath\(line\._lineContent\)/);
    assert.match(source, /status\.style\.marginLeft = 'auto'/);
});

test('free-text source image supports zoom reset and drag inspection', () => {
    assert.match(source, /const zoomOut = makeZoomButton\('−'/);
    assert.match(source, /const zoomReset = makeZoomButton\('100%'/);
    assert.match(source, /const zoomIn = makeZoomButton\('\+'/);
    assert.match(source, /imageScale = Math\.max\(1, Math\.min\(4,/);
    assert.match(source, /sourceViewer\.addEventListener\('pointermove'/);
    assert.match(source, /imageX = imageDrag\.imageX \+ event\.clientX - imageDrag\.x/);
    assert.match(source, /panel\._resetImageView\(\)/);
});

test('editing ASCII keeps the LaTeX review value synchronized', () => {
    assert.match(source, /const asciiToLatexPreview = value =>/);
    assert.match(source, /Display an expanded STACK interval in its original chained form/);
    assert.match(source, /\\mathrel\{\\\\land\}/);
    assert.match(source, /\\mathrel\{\\\\lor\}/);
    assert.ok(source.includes("latex = latex.replace(/\\bsqrt\\(([^()]*)\\)/g, '\\\\sqrt{$1}');"));
    assert.match(source, /sin\|cos\|tan/);
    assert.match(source, /line\.latex = asciiToLatexPreview\(line\.ascii\)/);
    assert.match(source, /line\.latex = line\.originalLatex \|\| asciiToLatexPreview\(line\.ascii\)/);
});

test('algebraic edits use the same blue edit cue and suggested wording', () => {
    assert.match(source, /recommendedanswer: 'Suggested'/);
    assert.match(source, /const fieldHighlighter = createChangeHighlighter\(field\)/);
    assert.match(source, /fieldHighlighter\.compare\(/);
    assert.match(source, /setProperty\('background-color', 'transparent', 'important'\)/);
    assert.match(source, /edited = editedMask\(originalValue, previousValue\)/);
    assert.match(hook, hookString('recommendedanswer'));
});

test('algebraic editing synchronizes the formula without changing OCR prose styling', () => {
    assert.match(source, /Keep the OCR prose styling, while synchronizing only its formula/);
    // The row's ASCII holds all its formulas, so an edit of a row with several replaces them all.
    assert.match(source, /mathParts\.length > 1 \? \[\{type: 'math', latex: line\.latex, text: line\.latex\}\]/);
    assert.match(source, /Object\.assign\(\{\}, part, \{latex: line\.latex, text: line\.latex\}\)/);
    assert.doesNotMatch(source, /const editedPreview = document\.createElement/);
});

test('LaTeX review remains black while ASCII edits use blue diff highlighting', () => {
    assert.match(source, /if \(selectedFormat === 'ascii'\)[\s\S]*fieldHighlighter\.compare\(line\.originalAscii, field\.value\)/);
    assert.match(source, /fieldHighlighter\.backdrop\.style\.display = 'none'/);
    assert.match(source, /setProperty\('color', '#1f2937', 'important'\)/);
});

test('insert recomputes the current selected value in STACK format', () => {
    assert.match(source, /const stackValueForLine = line =>/);
    assert.match(source, /if \(line\._validatedAscii === line\.ascii && line\._validatedStack\) return line\._validatedStack/);
    assert.match(source, /if \(!line\.edited && line\.stack\) return line\.stack/);
    assert.match(source, /return clientSideStackFallback\(line\.ascii\) \|\| line\.ascii \|\| line\.stack/);
    assert.match(source, /let stackValue = panel\._partialSelection[\s\S]*stackValueForLine\(line\)/);
    assert.match(source, /const validateAsciiLine = line =>/);
    assert.match(source, /stackValue = await validateAsciiLine\(line\)/);
    assert.match(source, /if \(line && ascii && !partial && \(line\.asciiFromMathpix \|\| line\.edited\)\)/);
    assert.match(source, /line\._validatedAscii = ascii/);
    assert.match(source, /if \(line\.asciiFromMathpix && !line\.edited && line\.ascii\)[\s\S]*validateAsciiLine\(line\)/);
    assert.match(source, /asciiFromMathpix: Boolean\(line\.ascii_from_mathpix\)/);
    // The inserted value is the validated STACK value, exactly as the box shows it.
    assert.match(source, /panel\._stackTextarea\.value = stackValue;[\s\S]*setAnswerValue\(answerBox, stackValue\)/);
    assert.match(source, /updateEditedControls\(\);\s*updateSelectedPreview\(\);/);
});

test('alpha tags are GitHub pre-releases rather than latest stable releases', () => {
    assert.match(releaseWorkflow, /if \[\[ "\$GITHUB_REF_NAME" == \*-\* \]\]/);
    assert.match(releaseWorkflow, /release_kind=\(--prerelease\)/);
    assert.match(releaseWorkflow, /"\$\{release_kind\[@\]\}"/);
});

test('edited ASCII is normalized and validated by STACK before insertion', () => {
    assert.match(source, /formData\.append\('ascii', ascii\)/);
    assert.match(convertEndpoint, /stack_converter::normalize_ascii\(\$ascii\)/);
    assert.match(convertEndpoint, /stack_ast_container::make_from_student_source/);
    assert.match(convertEndpoint, /caserror\.class\.php/);
    assert.match(convertEndpoint, /require_once\(\$stackcaserrorfile\)/);
    assert.match(convertEndpoint, /\$ast->get_valid\(\)/);
});

test('only the latest recognition request may update the result panel', () => {
    assert.match(source, /const requestCoordinator = \{/);
    assert.match(source, /const requestId = requestCoordinator\.begin\(\)/);
    assert.match(source, /if \(!requestCoordinator\.isCurrent\(requestId\)\) return/);
    assert.match(source, /if \(inputMode !== 'mobile' \|\| !requestCoordinator\.isCurrent\(requestId\)\)/);
});

test('mobile polling is serialized, reports failures, and stops after repeated errors', () => {
    assert.match(source, /if \(mobilePollInFlight \|\| !requestCoordinator\.isCurrent/);
    assert.match(source, /mobilePollInFlight = true/);
    assert.match(source, /mobilePollFailures >= 3/);
    assert.match(source, /config\.pollingfailed/);
});

test('dynamic teardown releases document listeners and hidden file inputs', () => {
    assert.match(source, /const lifecycleController = new AbortController\(\)/);
    assert.match(source, /signal: lifecycleSignal/);
    assert.match(source, /new MutationObserver/);
    assert.match(source, /lifecycleController\.abort\(\)/);
    assert.match(source, /fileInput\.remove\(\)/);
});

test('candidate radios have associated visible labels', () => {
    assert.match(source, /const body = document\.createElement\('label'\)/);
    assert.match(source, /body\.htmlFor = optionId/);
});

test('recognition endpoints are rate limited and return safe actionable errors', () => {
    assert.match(limiter, /cache::make\('local_hand2stack', 'ratelimit'\)/);
    assert.match(limiter, /ratelimitexceeded/);
    assert.match(apiResponse, /SAFE_ERROR_CODES/);
    assert.match(apiResponse, /'error_code' => \$errorcode/);
    assert.match(endpoints[0], /request_limiter::enforce\(\)/);
    assert.match(endpoints[1], /request_limiter::enforce\(\)/);
    assert.match(endpoints[5], /request_limiter::enforce\(\)/);
});

test('expired mobile pages fail before asking the user to take a photo', () => {
    const expiryCheck = mobilePage.indexOf("throw new moodle_exception('sessionexpired'");
    const pageHeader = mobilePage.indexOf('$OUTPUT->header()');
    assert.ok(expiryCheck >= 0);
    assert.ok(pageHeader > expiryCheck);
});

test('mobile polling preserves the complete Mathpix document text', () => {
    assert.match(installXml, /FIELD NAME="rawtext" TYPE="text"/);
    assert.match(mobileUpload, /\$record->rawtext = \$result\['raw_text'\]/);
    assert.match(sessionResult, /'raw_text' => \$record->rawtext/);
    assert.match(sessionResult, /document_builder::build_document_lines\(/);
});

test('matched sibling answers reject stale recognition and concurrent edits', () => {
    assert.match(source, /applyMatchedAnswers = async \(sourceBox, lines, isCurrent/);
    assert.match(source, /if \(!isCurrent\(\)\) return/);
    assert.match(source, /box\.value === valueBeforeValidation/);
});

test('syntax-hint auto-fill of sibling inputs is paused by default', () => {
    const config = moduleSource('config');
    const main = moduleSource('main');
    const anchors = moduleSource('modes/freetext/anchors');
    assert.match(config, /autofill: false,/);
    assert.match(main, /if \(config\.autofill\) \{\s*boxes\.filter\(isFreeTextInput\)/);
    // Nothing is extracted while it is paused: every call site checks the flag.
    const callers = ['ui/attach_button', 'ui/handwriting_panel', 'modes/freetext/view'].map(moduleSource);
    callers.forEach(caller => {
        const calls = caller.match(/applyMatchedAnswers\(/g) || [];
        const guarded = caller.match(/if \([^)]*config\.autofill\) \{\s*applyMatchedAnswers\(/g) || [];
        const earlyReturn = caller.match(/if \(!config\.autofill\) return;[\s\S]{0,400}applyMatchedAnswers\(/g) || [];
        assert.equal(guarded.length + earlyReturn.length, calls.length);
    });
});

test('a quiz in the keyboard condition shows no controls but still records', () => {
    const config = moduleSource('config');
    const main = moduleSource('main');
    assert.match(config, /inputMode: 'normal',/);
    const branch = main.match(/if \(config\.inputMode === 'logonly'\) \{([\s\S]*?)\n {8}\}/);
    assert.ok(branch, 'main must branch on the logonly input mode');
    assert.match(branch[1], /startResearch\(boxes\)/);
    assert.match(branch[1], /return;/);
    assert.doesNotMatch(branch[1], /attachButton|setupTargetBox|fetchMissingAnchors/);
    // The branch comes before any control is attached.
    assert.ok(main.indexOf("config.inputMode === 'logonly'") < main.indexOf('.forEach(attachButton)'));
    // A quiz set to off loads nothing at all.
    assert.match(hook, /if \(\$inputmode === input_mode::OFF\) \{\s*return;/);
    assert.match(hook, /'inputMode' => \$inputmode,/);
});

test('a locked answer\'s image follows a flex container instead of becoming a column in it', () => {
    const locked = moduleSource('modes/freetext/locked_answer');
    assert.match(locked, /\(inFlexParent \? parent : answerBox\)\.insertAdjacentElement\('afterend', figure\)/);
    assert.match(freeTextView, /container\.style\.boxSizing = 'border-box'/);
});

test('syntax-hint recovery is limited to an authorized question usage', () => {
    assert.match(anchorsEndpoint, /require_login\(\)/);
    assert.match(anchorsEndpoint, /require_sesskey\(\)/);
    assert.match(anchorsEndpoint, /local\/hand2stack:use/);
    assert.match(anchorsEndpoint, /quiz_attempts/);
    assert.match(anchorsEndpoint, /\$attempt->userid/);
    assert.match(anchorsEndpoint, /mod\/quiz:viewreports/);
    assert.match(anchorsEndpoint, /core_question_preview/);
    assert.match(anchorsEndpoint, /context_user::instance\(\$USER->id\)/);
});

test('candidate selection is delegated so MathJax updates cannot break the detail panel', () => {
    assert.match(source, /panel\._options\.addEventListener\('change'/);
    assert.match(source, /input\.dataset\.resultChoice = '1'/);
    assert.match(source, /selectLine\(index, resultLines\[index\]\)/);
    assert.match(source, /panel\._renderSelectedTimer = window\.setTimeout\(renderFormatRows, 0\)/);
    assert.doesNotMatch(source, /const selectLine = \(index, line\) => \{[\s\S]{0,400}selectLine\(index, resultLines\[index\]\)/);
});

test('handwriting canvas accepts only Pencil, stylus or mouse input without turning strokes into page scrolling', () => {
    assert.match(source, /touch-action:none/);
    assert.match(source, /overscroll-behavior:contain/);
    assert.doesNotMatch(source, /canvas\.style\.touchAction/);
    assert.doesNotMatch(source, /setPointerCapture|releasePointerCapture/);
    assert.match(source, /event\.pointerType === 'mouse' && event\.button !== 0/);
    assert.match(source, /const drawingTouch =/);
    assert.match(source, /touch\.touchType === 'stylus'/);
    assert.match(source, /if \(event\.pointerType === 'touch'\n/);
    assert.match(source, /isIPadWebKit && event\.pointerType === 'pen'/);
    assert.match(source, /addEventListener\('touchmove'.*\{passive: false\}/s);
});

test('handwriting canvas has a touch-friendly vertical resize handle', () => {
    assert.match(source, /canvasWrapper\.style\.cssText = 'position:relative;width:100%'/);
    assert.match(source, /resizeHandle\.style\.cssText = 'position:absolute;right:2px;bottom:2px;[\s\S]*cursor:nwse-resize;touch-action:none/);
    assert.match(source, /canvasWrapper\.append\(canvas, resizeHandle\)/);
    assert.match(source, /resizeHandle\.addEventListener\('pointerdown'/);
    assert.match(source, /Math\.max\(260, Math\.min\(1200,/);
    assert.match(source, /resizeStartWidth \+ event\.clientX - resizeStartX/);
    assert.match(source, /panel\.style\.width = Math\.round\(nextWidth\) \+ 'px'/);
    assert.match(hook, hookString('resizehandwriting'));
});

test('resizing expands the canvas backing store instead of stretching handwriting', () => {
    assert.match(source, /resizeScaleX = canvasBounds\.width > 0 \? canvas\.width \/ canvasBounds\.width : 1/);
    assert.match(source, /resizeScaleY = canvasBounds\.height > 0 \? canvas\.height \/ canvasBounds\.height : resizeScaleX/);
    assert.match(source, /canvas\.width = Math\.round\(resizedBounds\.width \* resizeScaleX\)/);
    assert.match(source, /canvas\.height = Math\.round\(resizedBounds\.height \* resizeScaleY\)/);
    assert.match(source, /canvas\.height = Math\.round[\s\S]*?redraw\(\)/);
});

test('canvas backing dimensions are synchronized before the first stroke', () => {
    assert.match(source, /const syncCanvasBackingStore = \(\) =>/);
    assert.match(source, /const syncEmptyCanvasBackingStore = \(\) =>/);
    assert.match(source, /expectedWidth = Math\.max\(1, Math\.round\(rect\.width \* canvasBackingScale\)\)/);
    assert.match(source, /expectedHeight = Math\.max\(1, Math\.round\(rect\.height \* canvasBackingScale\)\)/);
    assert.match(source, /const startStroke[\s\S]*?syncEmptyCanvasBackingStore\(\);[\s\S]*?canvasRect = canvas\.getBoundingClientRect\(\)/);
});

test('showing recognition results cannot stretch existing handwriting', () => {
    assert.match(source, /const canvasResizeObserver = new ResizeObserver/);
    assert.match(source, /canvasResizeObserver\.observe\(canvas\)/);
    assert.match(source, /syncCanvasBackingStore\(\)/);
    assert.match(source, /lifecycleSignal\.addEventListener\('abort', \(\) => canvasResizeObserver\.disconnect\(\)/);
    assert.match(source, /resultPanel\._layoutReference = handwritingPanel/);
    assert.match(source, /const referenceWidth = Math\.floor\(layoutReference\.getBoundingClientRect\(\)\.width\)/);
    assert.match(source, /layoutReference\.style\.width = referenceWidth \+ 'px'/);
    assert.match(source, /panel\.style\.width = referenceWidth \+ 'px'/);
});

test('an eraser miss does not consume an undo step', () => {
    assert.match(source, /stroke\.changed = eraseAt\(point\) \|\| stroke\.changed/);
    assert.match(source, /active\.erasing && !active\.changed\) history\.pop\(\)/);
});

test('plugin is loaded through the Moodle AMD API without inline configuration', () => {
    assert.match(hook, /js_call_amd\('local_hand2stack\/main', 'init'/);
    // Interface strings and endpoint URLs stay out of the js_call_amd arguments,
    // which Moodle warns about beyond 1024 characters.
    assert.match(hook, /strings_for_js\(\[/);
    assert.doesNotMatch(hook, /=> get_string\(/);
    assert.doesNotMatch(hook, /Url' =>/);
    assert.match(moduleSource('main'), /require\(\['core\/str'\]/);
    assert.doesNotMatch(hook, /<script|console\.log/);
});

test('API endpoints do not expose internal exception messages', () => {
    endpoints.forEach(endpoint => {
        assert.match(endpoint, /api_response::send_error\(\$error\)/);
        assert.doesNotMatch(endpoint, /'error'\s*=>\s*\$error->getMessage\(\)/);
    });
});

test('expired mobile sessions have a scheduled cleanup task', () => {
    assert.match(scheduledTasks, /local_hand2stack\\\\task\\\\cleanup_sessions/);
    assert.match(cleanupTask, /delete_records_select\('local_hand2stack_sess', 'expiresat < \?'/);
});

test('a Shift-click keeps the earlier anchor so it extends the formula selection', () => {
    const formulaSelect = moduleSource('ui/formula_select');
    assert.match(formulaSelect, /if \(didDrag \|\| !event\.shiftKey\) \{\s*rendered\._stackSelectionAnchor = start;/);
});

test('typing in the ASCII row discards a formula-part conversion still in flight', () => {
    const formatRows = moduleSource('modes/lines/format_rows');
    assert.match(formatRows, /panel\._partialSelection = null;\s*panel\._selectionRequestId = \(panel\._selectionRequestId \|\| 0\) \+ 1;/);
});

test('a mobile URL on the IPv6 loopback address warns like localhost', () => {
    const sessionCreate = fs.readFileSync(path.join(pluginRoot, 'session_create.php'), 'utf8');
    assert.match(sessionCreate, /\$mobilehost === '\[::1\]'/);
});

test('the research log download checks access, never exports a usage id, and names users only when identified', () => {
    const page = fs.readFileSync(path.join(pluginRoot, 'export.php'), 'utf8');
    const exporter = fs.readFileSync(path.join(pluginRoot, 'classes/local/research_export.php'), 'utf8');
    const settings = fs.readFileSync(path.join(pluginRoot, 'settings.php'), 'utf8');
    // A quiz's log needs the capability there; the whole study is a site admin page.
    assert.match(page, /require_login\(\$cm->course, false, \$cm\);[\s\S]*require_capability\('local\/hand2stack:exportlogs', \$context\);/);
    assert.match(page, /admin_externalpage_setup\('local_hand2stack_export'\)/);
    assert.match(settings, /'local_hand2stack_export',[\s\S]*'moodle\/site:config'/);
    const columns = exporter.match(/public const COLUMNS = \[([\s\S]*?)\];/)[1];
    assert.match(columns, /'anonattemptid'/);
    assert.doesNotMatch(columns, /'usageid'|'email'/);
    // Identity columns are filled only for a quiz that logs identified.
    assert.match(exporter, /LEFT JOIN \{user\} u ON u\.id = e\.userid AND e\.identified = 1/);
});

test('a mobile session returns the review rows its upload computed', () => {
    assert.match(mobileUpload, /\$record->lines = json_encode\(\$result\['lines'\]/);
    assert.match(sessionResult, /json_decode\(\(string\)\(\$record->lines \?\? ''\), true\)/);
    assert.match(sessionResult, /'lines' => \$lines,/);
});

test('the Converted for STACK box never shows a value Insert would not insert', () => {
    const view = moduleSource('modes/lines/view');
    const rows = moduleSource('modes/lines/format_rows');
    assert.match(view, /const needsValidation = line => Boolean\(line && line\.ascii && \(line\.asciiFromMathpix \|\| line\.edited\)\)/);
    assert.match(view, /if \(needsValidation\(line\)\) return '';/);
    assert.match(view, /panel\._stackTextarea\.value = selected \? stackValueForLine\(selected\)/);
    // The pause preview and a restore validate through the Insert's own request.
    assert.doesNotMatch(rows, /postAscii/);
    assert.equal((rows.match(/validateLine\(line\)/g) || []).length, 2);
});
