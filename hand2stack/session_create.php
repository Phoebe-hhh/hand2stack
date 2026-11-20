<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * session create.php for Hand2STACK.
 *
 * @package    local_hand2stack
 * @copyright  2026 Phoebe Huang
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define('AJAX_SCRIPT', true);

require_once(__DIR__ . '/../../config.php');

require_login();
require_sesskey();
require_capability('local/hand2stack:use', context_system::instance());

header('Content-Type: application/json; charset=utf-8');

try {
    global $DB, $USER;

    if (!get_config('local_hand2stack', 'enabled')) {
        throw new moodle_exception('pluginnotenabled', 'local_hand2stack');
    }

    if (!get_config('local_hand2stack', 'enablemobile')) {
        throw new moodle_exception('mobilenotenabled', 'local_hand2stack');
    }

    \local_hand2stack\local\input_mode::require_recognition_allowed();

    // Each session is a database row; a counter of its own keeps this from
    // using up the learner's recognition requests.
    \local_hand2stack\local\request_limiter::enforce('mobilesession');

    $now = time();
    $DB->delete_records_select('local_hand2stack_sess', 'expiresat < ?', [$now]);

    $sessionid = bin2hex(random_bytes(16));
    $record = (object)[
        'sessionid' => $sessionid,
        'userid' => $USER->id,
        'status' => 'waiting',
        'rawlatex' => '',
        'rawascii' => '',
        'rawtext' => '',
        'stack' => '',
        'resulttext' => '',
        'recognizer' => \local_hand2stack\ocr\recognizer_factory::choice_for_request(),
        'timecreated' => $now,
        'timemodified' => $now,
        'expiresat' => $now + 10 * 60,
    ];

    $DB->insert_record('local_hand2stack_sess', $record);

    $mobileurl = new moodle_url('/local/hand2stack/mobile.php', ['session' => $sessionid]);
    $mobileurlout = $mobileurl->out(false);

    $mobilebaseurl = trim((string)get_config('local_hand2stack', 'mobilebaseurl'));
    if ($mobilebaseurl !== '') {
        $mobileurlout = rtrim($mobilebaseurl, '/') . '/local/hand2stack/mobile.php?session=' . rawurlencode($sessionid);
    }

    $warning = '';
    $mobilehost = strtolower((string)parse_url($mobileurlout, PHP_URL_HOST));
    if ($mobilehost === 'localhost' || substr($mobilehost, -10) === '.localhost'
            || $mobilehost === '127.0.0.1' || $mobilehost === '[::1]') {
        $warning = get_string('mobilelocalhostwarning', 'local_hand2stack');
    }

    // Generate the QR code inside Moodle so the private mobile URL and session
    // identifier are never sent to a third-party QR service.
    $qrcode = new core_qrcode($mobileurlout);
    $qrsvg = $qrcode->getBarcodeSVGcode(4, 4, '#000000');

    echo json_encode([
        'success' => true,
        'session_id' => $sessionid,
        'mobile_url' => $mobileurlout,
        'mobile_url_warning' => $warning,
        'qr_svg' => $qrsvg,
        'expires_at' => $record->expiresat,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $error) {
    \local_hand2stack\local\api_response::send_error($error);
}
