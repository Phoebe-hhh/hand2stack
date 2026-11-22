<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * settings.php for Hand2STACK.
 *
 * @package    local_hand2stack
 * @copyright  2026 Phoebe Huang
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage(
        'local_hand2stack',
        get_string('pluginname', 'local_hand2stack')
    );

    if ($ADMIN->fulltree) {
        $settings->add(new admin_setting_configcheckbox(
            'local_hand2stack/enabled',
            get_string('enabled', 'local_hand2stack'),
            get_string('enabled_desc', 'local_hand2stack'),
            1
        ));

        $settings->add(new admin_setting_heading(
            'local_hand2stack/recognitionheading',
            get_string('recognitionheading', 'local_hand2stack'),
            ''
        ));

        // A quiz uses this backend unless its settings page chose another; see recognizer_factory.
        $settings->add(new admin_setting_configselect(
            'local_hand2stack/recognizer',
            get_string('recognizer', 'local_hand2stack'),
            get_string('recognizer_desc', 'local_hand2stack'),
            \local_hand2stack\ocr\recognizer_factory::DEFAULT,
            \local_hand2stack\ocr\recognizer_factory::choices()
        ));

        $settings->add(new admin_setting_configcheckbox(
            'local_hand2stack/recognizerforce',
            get_string('recognizerforce', 'local_hand2stack'),
            get_string('recognizerforce_desc', 'local_hand2stack'),
            0
        ));

        $settings->add(new admin_setting_configtext(
            'local_hand2stack/mathpixappid',
            get_string('mathpixappid', 'local_hand2stack'),
            get_string('mathpixappid_desc', 'local_hand2stack'),
            '',
            PARAM_TEXT
        ));

        $settings->add(new admin_setting_configpasswordunmask(
            'local_hand2stack/mathpixappkey',
            get_string('mathpixappkey', 'local_hand2stack'),
            get_string('mathpixappkey_desc', 'local_hand2stack'),
            ''
        ));

        $settings->add(new admin_setting_configpasswordunmask(
            'local_hand2stack/claudeapikey',
            get_string('claudeapikey', 'local_hand2stack'),
            get_string('claudeapikey_desc', 'local_hand2stack'),
            ''
        ));

        $settings->add(new admin_setting_configtext(
            'local_hand2stack/claudemodel',
            get_string('claudemodel', 'local_hand2stack'),
            get_string('claudemodel_desc', 'local_hand2stack'),
            \local_hand2stack\ocr\provider\claude::DEFAULT_MODEL,
            \local_hand2stack\ocr\recognizer_factory::MODEL_ID_PARAM
        ));

        $efforts = [];
        foreach (\local_hand2stack\ocr\provider\claude::EFFORTS as $effort) {
            $efforts[$effort] = get_string('claudeeffort_' . $effort, 'local_hand2stack');
        }
        $settings->add(new admin_setting_configselect(
            'local_hand2stack/claudeeffort',
            get_string('claudeeffort', 'local_hand2stack'),
            get_string('claudeeffort_desc', 'local_hand2stack'),
            \local_hand2stack\ocr\provider\claude::DEFAULT_EFFORT,
            $efforts
        ));

        $settings->add(new admin_setting_configtext(
            'local_hand2stack/claudetimeout',
            get_string('claudetimeout', 'local_hand2stack'),
            get_string('claudetimeout_desc', 'local_hand2stack'),
            \local_hand2stack\ocr\provider\claude::DEFAULT_TIMEOUT,
            PARAM_INT
        ));

        $settings->add(new admin_setting_configpasswordunmask(
            'local_hand2stack/deepseekapikey',
            get_string('deepseekapikey', 'local_hand2stack'),
            get_string('deepseekapikey_desc', 'local_hand2stack'),
            ''
        ));

        $settings->add(new admin_setting_configtext(
            'local_hand2stack/deepseekmodel',
            get_string('deepseekmodel', 'local_hand2stack'),
            get_string('deepseekmodel_desc', 'local_hand2stack'),
            \local_hand2stack\ocr\provider\deepseek::DEFAULT_MODEL,
            \local_hand2stack\ocr\recognizer_factory::MODEL_ID_PARAM
        ));

        $settings->add(new admin_setting_configtext(
            'local_hand2stack/deepseektimeout',
            get_string('deepseektimeout', 'local_hand2stack'),
            get_string('deepseektimeout_desc', 'local_hand2stack'),
            \local_hand2stack\ocr\provider\deepseek::DEFAULT_TIMEOUT,
            PARAM_INT
        ));

        $settings->add(new admin_setting_configpasswordunmask(
            'local_hand2stack/openaiapikey',
            get_string('openaiapikey', 'local_hand2stack'),
            get_string('openaiapikey_desc', 'local_hand2stack'),
            ''
        ));

        $settings->add(new admin_setting_configtext(
            'local_hand2stack/openaimodel',
            get_string('openaimodel', 'local_hand2stack'),
            get_string('openaimodel_desc', 'local_hand2stack'),
            \local_hand2stack\ocr\provider\openai::DEFAULT_MODEL,
            \local_hand2stack\ocr\recognizer_factory::MODEL_ID_PARAM
        ));

        $efforts = [];
        foreach (\local_hand2stack\ocr\provider\openai::EFFORTS as $effort) {
            $efforts[$effort] = get_string('claudeeffort_' . $effort, 'local_hand2stack');
        }
        $settings->add(new admin_setting_configselect(
            'local_hand2stack/openaieffort',
            get_string('openaieffort', 'local_hand2stack'),
            get_string('openaieffort_desc', 'local_hand2stack'),
            \local_hand2stack\ocr\provider\openai::DEFAULT_EFFORT,
            $efforts
        ));

        $settings->add(new admin_setting_configtext(
            'local_hand2stack/openaitimeout',
            get_string('openaitimeout', 'local_hand2stack'),
            get_string('openaitimeout_desc', 'local_hand2stack'),
            \local_hand2stack\ocr\provider\openai::DEFAULT_TIMEOUT,
            PARAM_INT
        ));

        $settings->add(new admin_setting_configpasswordunmask(
            'local_hand2stack/geminiapikey',
            get_string('geminiapikey', 'local_hand2stack'),
            get_string('geminiapikey_desc', 'local_hand2stack'),
            ''
        ));

        $settings->add(new admin_setting_configtext(
            'local_hand2stack/geminimodel',
            get_string('geminimodel', 'local_hand2stack'),
            get_string('geminimodel_desc', 'local_hand2stack'),
            \local_hand2stack\ocr\provider\gemini::DEFAULT_MODEL,
            \local_hand2stack\ocr\recognizer_factory::MODEL_ID_PARAM
        ));

        $settings->add(new admin_setting_configtext(
            'local_hand2stack/geminitimeout',
            get_string('geminitimeout', 'local_hand2stack'),
            get_string('geminitimeout_desc', 'local_hand2stack'),
            \local_hand2stack\ocr\provider\gemini::DEFAULT_TIMEOUT,
            PARAM_INT
        ));

        $settings->add(new admin_setting_configtext(
            'local_hand2stack/customname',
            get_string('customname', 'local_hand2stack'),
            get_string('customname_desc', 'local_hand2stack'),
            '',
            PARAM_TEXT
        ));

        $settings->add(new admin_setting_configtext(
            'local_hand2stack/customurl',
            get_string('customurl', 'local_hand2stack'),
            get_string('customurl_desc', 'local_hand2stack'),
            '',
            PARAM_URL
        ));

        $settings->add(new admin_setting_configtext(
            'local_hand2stack/custommodel',
            get_string('custommodel', 'local_hand2stack'),
            get_string('custommodel_desc', 'local_hand2stack'),
            '',
            \local_hand2stack\ocr\recognizer_factory::MODEL_ID_PARAM
        ));

        $settings->add(new admin_setting_configpasswordunmask(
            'local_hand2stack/customapikey',
            get_string('customapikey', 'local_hand2stack'),
            get_string('customapikey_desc', 'local_hand2stack'),
            ''
        ));

        $settings->add(new admin_setting_configtext(
            'local_hand2stack/customauthheader',
            get_string('customauthheader', 'local_hand2stack'),
            get_string('customauthheader_desc', 'local_hand2stack'),
            \local_hand2stack\ocr\provider\custom::DEFAULT_AUTH_HEADER,
            '/^[A-Za-z0-9-]*$/'
        ));

        $formats = [];
        foreach (\local_hand2stack\ocr\provider\custom::FORMATS as $format) {
            $formats[$format] = get_string('customformat_' . $format, 'local_hand2stack');
        }
        $settings->add(new admin_setting_configselect(
            'local_hand2stack/customformat',
            get_string('customformat', 'local_hand2stack'),
            get_string('customformat_desc', 'local_hand2stack'),
            \local_hand2stack\ocr\provider\custom::DEFAULT_FORMAT,
            $formats
        ));

        $reasonings = [];
        foreach (\local_hand2stack\ocr\provider\custom::REASONING as $reasoning) {
            $reasonings[$reasoning] = get_string('customreasoning_' . ($reasoning === '' ? 'unset' : $reasoning),
                'local_hand2stack');
        }
        $settings->add(new admin_setting_configselect(
            'local_hand2stack/customreasoning',
            get_string('customreasoning', 'local_hand2stack'),
            get_string('customreasoning_desc', 'local_hand2stack'),
            '',
            $reasonings
        ));

        $settings->add(new admin_setting_configtext(
            'local_hand2stack/custommaxtokens',
            get_string('custommaxtokens', 'local_hand2stack'),
            get_string('custommaxtokens_desc', 'local_hand2stack'),
            \local_hand2stack\ocr\provider\custom::DEFAULT_MAX_TOKENS,
            PARAM_INT
        ));

        $settings->add(new admin_setting_configtext(
            'local_hand2stack/customtimeout',
            get_string('customtimeout', 'local_hand2stack'),
            get_string('customtimeout_desc', 'local_hand2stack'),
            \local_hand2stack\ocr\provider\custom::DEFAULT_TIMEOUT,
            PARAM_INT
        ));

        // One backend's settings at a time: the others keep their saved values.
        $backendsettings = [
            'mathpix' => ['mathpixappid', 'mathpixappkey'],
            'claude' => ['claudeapikey', 'claudemodel', 'claudeeffort', 'claudetimeout'],
            'deepseek' => ['deepseekapikey', 'deepseekmodel', 'deepseektimeout'],
            'openai' => ['openaiapikey', 'openaimodel', 'openaieffort', 'openaitimeout'],
            'gemini' => ['geminiapikey', 'geminimodel', 'geminitimeout'],
            'custom' => ['customname', 'customurl', 'custommodel', 'customapikey', 'customauthheader', 'customformat',
                'customreasoning', 'custommaxtokens', 'customtimeout'],
        ];
        foreach ($backendsettings as $backend => $names) {
            foreach ($names as $name) {
                $settings->hide_if('local_hand2stack/' . $name, 'local_hand2stack/recognizer', 'neq', $backend);
            }
        }

        $settings->add(new admin_setting_heading(
            'local_hand2stack/generalheading',
            get_string('generalheading', 'local_hand2stack'),
            ''
        ));

        $settings->add(new admin_setting_configtext(
            'local_hand2stack/maxfilesize',
            get_string('maxfilesize', 'local_hand2stack'),
            get_string('maxfilesize_desc', 'local_hand2stack'),
            2,
            PARAM_INT
        ));

        $settings->add(new admin_setting_configtext(
            'local_hand2stack/ratelimit',
            get_string('ratelimit', 'local_hand2stack'),
            get_string('ratelimit_desc', 'local_hand2stack'),
            20,
            PARAM_INT
        ));

        $settings->add(new admin_setting_configcheckbox(
            'local_hand2stack/enablemobile',
            get_string('enablemobile', 'local_hand2stack'),
            get_string('enablemobile_desc', 'local_hand2stack'),
            1
        ));

        $settings->add(new admin_setting_configtext(
            'local_hand2stack/mobilebaseurl',
            get_string('mobilebaseurl', 'local_hand2stack'),
            get_string('mobilebaseurl_desc', 'local_hand2stack'),
            '',
            PARAM_URL
        ));

        $settings->add(new admin_setting_heading(
            'local_hand2stack/researchheading',
            get_string('researchheading', 'local_hand2stack'),
            get_string('researchheading_desc', 'local_hand2stack')
        ));

        $settings->add(new admin_setting_configcheckbox(
            'local_hand2stack/researchlogging',
            get_string('researchlogging', 'local_hand2stack'),
            get_string('researchlogging_desc', 'local_hand2stack'),
            0
        ));

        $settings->add(new admin_setting_configtext(
            'local_hand2stack/researchstudyid',
            get_string('researchstudyid', 'local_hand2stack'),
            get_string('researchstudyid_desc', 'local_hand2stack'),
            '',
            PARAM_ALPHANUMEXT
        ));
    }

    $ADMIN->add('localplugins', $settings);

    // A whole study at once spans every course, so only site administrators.
    $ADMIN->add('localplugins', new admin_externalpage(
        'local_hand2stack_export',
        get_string('exportlogsadmin', 'local_hand2stack'),
        new moodle_url('/local/hand2stack/export.php'),
        'moodle/site:config'
    ));
}
