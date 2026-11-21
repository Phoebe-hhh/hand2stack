// This file is part of Moodle - http://moodle.org/.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// @package local_hand2stack
// @copyright 2026 Phoebe Huang
// @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later

/**
 * Entry point: find the STACK answer boxes and attach Hand2STACK to them.
 *
 * @module local_hand2stack/main
 */
define([
    'local_hand2stack/config',
    'local_hand2stack/core/stack_inputs',
    'local_hand2stack/core/research_observer',
    'local_hand2stack/core/api',
    'local_hand2stack/ui/attach_button',
    'local_hand2stack/modes/freetext/working',
    'local_hand2stack/modes/freetext/anchors',
    'local_hand2stack/modes/freetext/locked_answer'
], function(
    Config, StackInputs, ResearchObserver, Api, AttachButton, Working, Anchors, LockedAnswer
) {
    const {pluginUrl, replaceLegacyNodeUrl, defaultConfig, stringKeys, config} = Config;
    const {
        prepareProcessInputs, findAnswerBoxes, findResearchBoxes, findLockedFreeTextBoxes, isFreeTextInput,
        captureAnswerAnchor, findSiblingAnswerBoxes
    } = StackInputs;
    const {startResearch} = ResearchObserver;
    const {fetchMissingAnchors} = Api;
    const {attachButton} = AttachButton;
    const {bindFreeTextProcess} = Working;
    const {setupTargetBox} = Anchors;
    const {showSavedSourceImage} = LockedAnswer;

    const run = async () => {
        prepareProcessInputs();
        const lockedBoxes = findLockedFreeTextBoxes();
        const boxes = findAnswerBoxes();
        // A quiz page without STACK answers is left exactly as Moodle made it.
        const mainContent = document.querySelector('.main-inner');
        if (mainContent && (boxes.length || lockedBoxes.length) && (document.body.id === 'page-mod-quiz-attempt'
                || document.body.id === 'page-question-bank-previewquestion-preview')) {
            mainContent.style.maxWidth = '1200px';
        }
        lockedBoxes.forEach(showSavedSourceImage);
        if (!boxes.length) {
            // A review page, or a question locked after Check, has only locked answers.
            startResearch(findResearchBoxes(), false);
            return;
        }
        // The keyboard condition of a study: no Hand2STACK controls, but the
        // process input is still kept in sync and typing is still recorded.
        if (config.inputMode === 'logonly') {
            boxes.forEach(bindFreeTextProcess);
            startResearch(boxes);
            return;
        }
        // Start the research clock before any asynchronous UI setup so the
        // initial snapshot means "when the question became available".
        startResearch(boxes);
        // With auto-fill on, anchored inputs next to a free-text box are filled
        // from that box's working, not captured alone. While it is paused,
        // every input gets its own buttons.
        boxes.forEach(captureAnswerAnchor);
        boxes.forEach(bindFreeTextProcess);
        const candidates = new Set();
        if (config.autofill) {
            boxes.filter(isFreeTextInput).forEach(source => {
                findSiblingAnswerBoxes(source).forEach(box => candidates.add(box));
            });
        }
        boxes.filter(box => !candidates.has(box)).forEach(attachButton);
        await fetchMissingAnchors(Array.from(candidates));
        candidates.forEach(box => (box.dataset.hand2stackAnchor ? setupTargetBox(box) : attachButton(box)));
    };

    // The interface strings in the site's language. The page preloaded them
    // (strings_for_js), so core/str answers without a request; if it cannot,
    // the English defaults stay. core/str is Moodle's module, loaded here
    // rather than as a dependency so this file also loads outside Moodle.
    const loadStrings = () => new Promise(resolve => {
        if (typeof require !== 'function') {
            resolve();
            return;
        }
        const keys = Object.keys(stringKeys);
        const use = (key, value) => {
            if (typeof value === 'string' && value !== '') config[key] = value;
        };
        require(['core/str'], Str => {
            Promise.resolve(Str.get_strings(keys.map(key => ({key: stringKeys[key], component: 'local_hand2stack'}))))
                .then(values => keys.forEach((key, index) => use(key, values[index])))
                // get_strings fails as a whole when one string fails. Load them
                // one by one, so only a missing one keeps its English default.
                .catch(error => {
                    window.console.warn('[hand2stack] could not load interface strings together:', error);
                    return Promise.all(keys.map(key => Promise.resolve(Str.get_string(stringKeys[key], 'local_hand2stack'))
                        .then(value => use(key, value), () => undefined)));
                })
                .then(resolve, resolve);
        }, resolve);
    });

    const init = suppliedConfig => {
        Object.assign(config, defaultConfig, suppliedConfig || {});
        config.recognizeUrl = replaceLegacyNodeUrl(config.recognizeUrl || config.apiurl, pluginUrl('recognize.php'));
        config.strokesUrl = replaceLegacyNodeUrl(config.strokesUrl, pluginUrl('strokes.php'));
        config.convertUrl = replaceLegacyNodeUrl(config.convertUrl, pluginUrl('convert.php'));
        config.anchorsUrl = config.anchorsUrl || pluginUrl('anchors.php');
        config.eventUrl = config.eventUrl || pluginUrl('event.php');
        config.sessionCreateUrl = replaceLegacyNodeUrl(config.sessionCreateUrl, pluginUrl('session_create.php'));
        config.sessionResultUrl = replaceLegacyNodeUrl(
            config.sessionResultUrl || config.sessionResultBaseUrl,
            pluginUrl('session_result.php')
        );
        config.sesskey = config.sesskey || (window.M && M.cfg && M.cfg.sesskey) || '';
        loadStrings().then(run).catch(error => window.console.error('[hand2stack] could not start:', error));
    };

    return {init};
});
