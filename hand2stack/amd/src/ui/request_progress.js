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
 * What a learner sees while a recognition request runs: a spinner, the stage
 * (uploading, then recognizing), the seconds so far, a note once it is slow,
 * and a Cancel button. It also gives up when the service is long past its
 * own time limit, so a request never hangs without an answer.
 *
 * @module local_hand2stack/ui/request_progress
 */
define(['local_hand2stack/config'], function(Config) {
    const {config} = Config;

    // After this long the learner is told the request is still running.
    const SLOW_AFTER_MS = 15000;
    // Room beyond the backend's own limit for the conversion that follows it.
    const TIMEOUT_MARGIN_SECONDS = 20;

    const fill = (template, value) => String(template).replace('{$a}', value);

    /**
     * Show the progress of one request inside host until finish() is called.
     *
     * @param {HTMLElement} host Where the progress line goes; emptied first.
     * @return {Object} the options for api.js's postImage() and postStrokes()
     *     (signal, onUploadProgress, onUploaded), failure(error) and finish().
     */
    const startRequestProgress = host => {
        const controller = new AbortController();
        const startedAt = Date.now();
        let stage = 'uploading';
        let uploadFraction = null;
        let ending = '';
        let timeoutTimer = null;

        const box = document.createElement('span');
        box.className = 'local-hand2stack-progress';
        const spinner = document.createElement('span');
        spinner.className = 'local-hand2stack-spinner';
        spinner.setAttribute('aria-hidden', 'true');
        // Screen readers hear the stage and the slow note, not every second.
        const stageText = document.createElement('span');
        stageText.setAttribute('role', 'status');
        stageText.setAttribute('aria-live', 'polite');
        const elapsed = document.createElement('span');
        elapsed.className = 'local-hand2stack-progress-elapsed';
        elapsed.setAttribute('aria-hidden', 'true');
        const cancel = document.createElement('button');
        cancel.type = 'button';
        cancel.className = 'btn btn-link btn-sm local-hand2stack-progress-cancel';
        cancel.textContent = config.cancelrecognition || 'Cancel';
        const slow = document.createElement('span');
        slow.className = 'local-hand2stack-progress-slow';
        slow.setAttribute('role', 'status');
        slow.setAttribute('aria-live', 'polite');
        box.append(spinner, stageText, elapsed, cancel, slow);
        host.textContent = '';
        host.appendChild(box);

        const render = () => {
            const ms = Date.now() - startedAt;
            let label = stage === 'uploading'
                ? (config.uploadingimage || 'Uploading image...')
                : (config.uploading || 'Recognizing...');
            if (stage === 'uploading' && uploadFraction !== null) {
                label += ' ' + Math.round(uploadFraction * 100) + '%';
            }
            if (stageText.textContent !== label) stageText.textContent = label;
            elapsed.textContent = fill(config.elapsedseconds || '{$a} s', Math.floor(ms / 1000));
            const slowText = ms >= SLOW_AFTER_MS ? (config.recognitionslow || '') : '';
            if (slow.textContent !== slowText) slow.textContent = slowText;
        };
        render();
        const ticker = window.setInterval(render, 1000);

        const stop = reason => {
            if (ending) return;
            ending = reason;
            controller.abort();
        };
        cancel.addEventListener('click', () => stop('cancelled'));

        const uploaded = () => {
            if (stage !== 'uploading') return;
            stage = 'recognizing';
            render();
            // The service's own clock starts once the image has arrived.
            const seconds = Number(config.recognitionTimeout) > 0 ? Number(config.recognitionTimeout) : 90;
            timeoutTimer = window.setTimeout(() => stop('timedout'),
                (seconds + TIMEOUT_MARGIN_SECONDS) * 1000);
        };

        return {
            signal: controller.signal,
            onUploadProgress: fraction => {
                if (stage !== 'uploading') return;
                uploadFraction = Math.max(0, Math.min(1, fraction));
                render();
            },
            onUploaded: uploaded,
            /**
             * The error to show and log for a failed request: a cancel or a
             * timeout from this widget gets its own message and code.
             *
             * @param {Error} error What the request threw.
             * @return {Error} with cancelled set when the learner cancelled.
             */
            failure: error => {
                if (ending === 'timedout') {
                    const timedOut = new Error(config.recognitiontimedout || 'The recognition service did not answer in time.');
                    timedOut.code = 'client_timeout';
                    return timedOut;
                }
                if (ending === 'cancelled') {
                    const cancelled = new Error(config.recognitioncancelled || 'Recognition cancelled.');
                    cancelled.code = 'cancelled';
                    cancelled.cancelled = true;
                    return cancelled;
                }
                return error;
            },
            finish: () => {
                window.clearInterval(ticker);
                if (timeoutTimer) window.clearTimeout(timeoutTimer);
                box.remove();
            }
        };
    };

    return {startRequestProgress, SLOW_AFTER_MS, TIMEOUT_MARGIN_SECONDS};
});
