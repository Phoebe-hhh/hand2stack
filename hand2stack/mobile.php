<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * mobile.php for Hand2STACK.
 *
 * @package    local_hand2stack
 * @copyright  2026 Phoebe Huang
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
require_once(__DIR__ . '/../../config.php');

$sessionid = required_param('session', PARAM_ALPHANUMEXT);

require_login();
require_capability('local/hand2stack:use', context_system::instance());

global $DB, $PAGE, $OUTPUT, $USER;

if (!get_config('local_hand2stack', 'enabled')) {
    throw new moodle_exception('pluginnotenabled', 'local_hand2stack');
}
if (!get_config('local_hand2stack', 'enablemobile')) {
    throw new moodle_exception('mobilenotenabled', 'local_hand2stack');
}

$record = $DB->get_record('local_hand2stack_sess', ['sessionid' => $sessionid], '*', MUST_EXIST);
if ((int)$record->userid !== (int)$USER->id) {
    throw new moodle_exception('nopermissions', 'error', '', get_string('view'));
}
if ((int)$record->expiresat < time()) {
    throw new moodle_exception('sessionexpired', 'local_hand2stack');
}

$PAGE->set_url(new moodle_url('/local/hand2stack/mobile.php', ['session' => $sessionid]));
$PAGE->set_context(context_system::instance());
$PAGE->set_title(get_string('mobileuploadbtn', 'local_hand2stack'));
$PAGE->set_heading(get_string('mobileuploadbtn', 'local_hand2stack'));

echo $OUTPUT->header();
?>
<div class="local-hand2stack-mobile">
    <p><?php echo s(get_string('mobileuploadinstructions', 'local_hand2stack')); ?></p>
    <input id="local-hand2stack-mobile-file" type="file" accept="image/*" capture="environment" style="display: none;">
    <button id="local-hand2stack-mobile-camera" type="button" class="btn btn-secondary">
        <?php echo s(get_string('takephoto', 'local_hand2stack')); ?>
    </button>
    <span id="local-hand2stack-mobile-filename" style="display: inline-block; margin: 0 0.75rem;"></span>
    <button id="local-hand2stack-mobile-submit" type="button" class="btn btn-primary" disabled>
        <?php echo s(get_string('usethisphoto', 'local_hand2stack')); ?>
    </button>
    <div id="local-hand2stack-mobile-status" style="margin-top: 1rem;"></div>
    <pre id="local-hand2stack-mobile-result" style="margin-top: 1rem; display: none;"></pre>
</div>
<script>
(function() {
    const fileInput = document.getElementById('local-hand2stack-mobile-file');
    const cameraBtn = document.getElementById('local-hand2stack-mobile-camera');
    const filename = document.getElementById('local-hand2stack-mobile-filename');
    const submitBtn = document.getElementById('local-hand2stack-mobile-submit');
    const status = document.getElementById('local-hand2stack-mobile-status');
    const result = document.getElementById('local-hand2stack-mobile-result');
    const uploadUrl = <?php echo json_encode((new moodle_url('/local/hand2stack/mobile_upload.php'))->out(false)); ?>;
    const sessionId = <?php echo json_encode($sessionid); ?>;
    const sesskey = <?php echo json_encode(sesskey()); ?>;

    cameraBtn.addEventListener('click', function() {
        fileInput.click();
    });

    fileInput.addEventListener('change', function() {
        const file = fileInput.files && fileInput.files[0];
        filename.textContent = file ? file.name : '';
        submitBtn.disabled = !file;
        status.textContent = '';
        result.style.display = 'none';
    });

    // The same progress as on the quiz page: stage, seconds so far, a note
    // once it is slow, Cancel, and a time limit once the photo has arrived.
    const strings = <?php echo json_encode([
        'uploadingimage' => get_string('uploadingimage', 'local_hand2stack'),
        'recognizing' => get_string('uploading', 'local_hand2stack'),
        'elapsedseconds' => get_string('elapsedseconds', 'local_hand2stack'),
        'slow' => get_string('recognitionslow', 'local_hand2stack'),
        'cancel' => get_string('cancelrecognition', 'local_hand2stack'),
        'cancelled' => get_string('recognitioncancelled', 'local_hand2stack'),
        'timedout' => get_string('recognitiontimedout', 'local_hand2stack'),
        'failed' => get_string('recognizefailed', 'local_hand2stack'),
        'complete' => get_string('mobileuploadcomplete', 'local_hand2stack'),
    ]); ?>;
    const timeoutMs = (<?php echo (int)\local_hand2stack\ocr\recognizer_factory::timeout_seconds(
        (string)$record->recognizer); ?> + 20) * 1000;
    const slowAfterMs = 15000;

    submitBtn.addEventListener('click', function() {
        const file = fileInput.files && fileInput.files[0];
        if (!file) {
            status.textContent = <?php echo json_encode(get_string('nofilechosen', 'local_hand2stack')); ?>;
            return;
        }

        cameraBtn.disabled = true;
        submitBtn.disabled = true;
        result.style.display = 'none';

        const box = document.createElement('span');
        box.className = 'local-hand2stack-progress';
        const spinner = document.createElement('span');
        spinner.className = 'local-hand2stack-spinner';
        spinner.setAttribute('aria-hidden', 'true');
        const stageText = document.createElement('span');
        stageText.setAttribute('role', 'status');
        stageText.setAttribute('aria-live', 'polite');
        const elapsed = document.createElement('span');
        elapsed.className = 'local-hand2stack-progress-elapsed';
        elapsed.setAttribute('aria-hidden', 'true');
        const cancel = document.createElement('button');
        cancel.type = 'button';
        cancel.className = 'btn btn-link btn-sm local-hand2stack-progress-cancel';
        cancel.textContent = strings.cancel;
        const slow = document.createElement('span');
        slow.className = 'local-hand2stack-progress-slow';
        slow.setAttribute('role', 'status');
        slow.setAttribute('aria-live', 'polite');
        box.append(spinner, stageText, elapsed, cancel, slow);
        status.textContent = '';
        status.appendChild(box);

        const startedAt = Date.now();
        let uploaded = false;
        let fraction = null;
        let ending = '';
        let timeoutTimer = null;
        const render = function() {
            const ms = Date.now() - startedAt;
            const label = uploaded ? strings.recognizing
                : strings.uploadingimage + (fraction === null ? '' : ' ' + Math.round(fraction * 100) + '%');
            if (stageText.textContent !== label) stageText.textContent = label;
            elapsed.textContent = strings.elapsedseconds.replace('{$a}', Math.floor(ms / 1000));
            const slowText = ms >= slowAfterMs ? strings.slow : '';
            if (slow.textContent !== slowText) slow.textContent = slowText;
        };
        render();
        const ticker = window.setInterval(render, 1000);

        const formData = new FormData();
        formData.append('image', file);
        formData.append('session', sessionId);
        formData.append('sesskey', sesskey);

        // XMLHttpRequest, as only it says when the photo has been uploaded.
        const xhr = new XMLHttpRequest();
        xhr.open('POST', uploadUrl);
        const done = function(message, data) {
            window.clearInterval(ticker);
            if (timeoutTimer) window.clearTimeout(timeoutTimer);
            status.textContent = message;
            if (data) {
                result.style.display = 'block';
                result.textContent = data.stack || '';
            }
            cameraBtn.disabled = false;
            submitBtn.disabled = false;
        };
        cancel.addEventListener('click', function() {
            ending = 'cancelled';
            xhr.abort();
        });
        xhr.upload.addEventListener('progress', function(event) {
            if (!uploaded && event.lengthComputable && event.total > 0) {
                fraction = event.loaded / event.total;
                render();
            }
        });
        xhr.upload.addEventListener('load', function() {
            if (uploaded) return;
            uploaded = true;
            render();
            timeoutTimer = window.setTimeout(function() {
                ending = 'timedout';
                xhr.abort();
            }, timeoutMs);
        });
        xhr.addEventListener('load', function() {
            let data = null;
            try {
                data = JSON.parse(xhr.responseText);
            } catch (error) {
                data = null;
            }
            if (xhr.status < 200 || xhr.status >= 300 || !data || !data.success) {
                done(strings.failed + ' ' + ((data && data.error) || ('HTTP ' + xhr.status)));
                return;
            }
            done(strings.complete, data);
        });
        xhr.addEventListener('error', function() {
            done(strings.failed + ' Network error');
        });
        xhr.addEventListener('abort', function() {
            done(ending === 'timedout' ? strings.timedout : strings.cancelled);
        });
        xhr.send(formData);
    });
})();
</script>
<?php
echo $OUTPUT->footer();
