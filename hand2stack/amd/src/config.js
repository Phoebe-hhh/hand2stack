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
 * Plugin settings from the server, with the defaults they fall back to, and the device in use.
 *
 * @module local_hand2stack/config
 */
define([], function() {
    const pluginUrl = (path) => {
        const moodleRoot = window.M && M.cfg && M.cfg.wwwroot
            ? String(M.cfg.wwwroot).replace(/\/$/, '')
            : window.location.origin;
        return moodleRoot + '/local/hand2stack/' + path;
    };

    const replaceLegacyNodeUrl = (url, fallback) => {
        if (!url || /:3001\b/.test(url) || /\/mobile\/[A-Za-z0-9]+/.test(url)) {
            return fallback;
        }
        return url;
    };

    const defaultConfig = {
        recognizeUrl: '',
        strokesUrl: '',
        convertUrl: '',
        anchorsUrl: '',
        sessionCreateUrl: '',
        sessionResultUrl: '',
        eventUrl: '',
        // normal, or logonly for a study's keyboard condition.
        inputMode: 'normal',
        research: {enabled: false, schemaVersion: 1},
        sesskey: '',
        enablemobile: true,
        // Seconds the recognition backend waits for its service.
        recognitionTimeout: 90,
        // Filling a Free-text question's other inputs from the working, by
        // their Syntax hints, is paused: the match was unreliable on
        // handwritten working. It may return with a per-question setting.
        autofill: false,
        uploadbtn: 'Upload math image',
        mobilebtn: 'Mobile Math Upload',
        camerabtn: 'Take a photo',
        uploading: 'Recognizing...',
        recognizefailed: 'Recognition failed.',
        recognizedresults: 'Recognized results',
        selectanswer: 'Select the answer to insert into STACK:',
        recognizedworking: 'Recognized mathematical working. Review or edit it before inserting:',
        selectpart: 'Click a symbol, or drag across the formula to select a range.',
        recommendedanswer: 'Suggested',
        edited: 'Edited',
        restoreocr: 'Restore OCR result',
        stackpreview: 'STACK input preview:',
        convertedstack: 'Converted for STACK:',
        originalwork: 'Original work',
        confirmrecognition: 'Review recognized content',
        freetextworkflow: 'Photo / iPad handwriting → Free text',
        recognizedfullanswer: 'Complete recognized answer · editable',
        freetexthelp: 'Edit text directly; formulas use ASCII math markers. Paragraphs and line breaks are preserved.',
        editedhighlighthelp: 'Blue text shows your changes.',
        directsubmithelp: 'Edits here are used directly as your Free-text answer.',
        zoomin: 'Zoom in',
        zoomout: 'Zoom out',
        resetzoom: 'Reset zoom',
        dragimage: 'Drag to inspect the enlarged image',
        insertanswer: 'Insert answer',
        rawlatex: 'Raw LaTeX',
        recognizedformat: 'Recognized format:',
        asciimath: 'ASCII',
        lineprefix: 'Line',
        creatingmobilesession: 'Creating mobile upload session...',
        waitingmobileupload: 'Waiting for mobile upload...',
        textline: 'text',
        mobilescantip: 'Scan the QR code with your phone, log in if needed, and upload the image.',
        mobilesessionnotcreated: 'Session not created',
        mobileuploadreceived: 'Successfully received mobile result. You can upload another photo with the same QR code.',
        mobileuploadexpired: 'This mobile upload session has expired.',
        mobileuploadtimeout: 'Timeout waiting for result. Please create a new session.',
        mobilesessionfailed: 'Failed to create mobile session:',
        conversioninprogress: 'Converting and validating...',
        pollingfailed: 'The mobile connection was interrupted. Retrying...',
        handwritebtn: 'Handwrite math',
        handwriteinstructions: 'Write with Apple Pencil, a stylus, or a mouse. Fingers do not write, '
            + 'so a resting hand leaves no marks. To scroll, drag outside the writing area.',
        resizehandwriting: 'Drag to resize the writing area',
        draw: 'Pen',
        eraser: 'Eraser',
        extractedfromworking: 'Extracted from your working',
        anchornotfound: 'Could not find {$a} in the recognized working. Please enter it manually.',
        filledfromlastline: 'No line starting with {$a} was found, so this was filled from the last line of your working. Please check it.',
        anchorconvertfailed: 'Found {$a} in the recognized working, but could not convert it. Please enter it manually.',
        fallbackconvertfailed: 'Could not read {$a->label} from the last line {$a->line}. Please enter it manually.',
        pensize: 'Pen size',
        penthin: 'Thin pen',
        penmedium: 'Medium pen',
        penthick: 'Thick pen',
        undo: 'Undo',
        clear: 'Clear',
        recognizestrokes: 'Recognize handwriting',
        nostrokes: 'Write an expression first.',
        uploadingimage: 'Uploading image...',
        elapsedseconds: '{$a} s',
        recognitionslow: 'This is taking longer than usual. Recognition is still running; the page has not frozen.',
        cancelrecognition: 'Cancel',
        recognitioncancelled: 'Recognition cancelled.',
        recognitiontimedout: 'The recognition service did not answer in time. Please try again.'
    };

    // The interface strings among the defaults, which main.js replaces with
    // the site's language through core/str: config key => language string.
    const notStrings = [
        'recognizeUrl', 'strokesUrl', 'convertUrl', 'anchorsUrl', 'sessionCreateUrl', 'sessionResultUrl',
        'eventUrl', 'inputMode', 'sesskey'
    ];
    const stringKeys = {};
    Object.keys(defaultConfig).forEach(key => {
        if (typeof defaultConfig[key] === 'string' && !notStrings.includes(key)) {
            stringKeys[key] = key === 'mobilebtn' ? 'mobileuploadbtn' : key;
        }
    });

    // One object shared by every module; init() fills it in place.
    const config = {};

    const isIPadWebKit = /iPad|iPhone|iPod/.test(navigator.userAgent)
        || (/Macintosh/.test(navigator.userAgent) && navigator.maxTouchPoints > 1);

    const isMobileOrTablet = isIPadWebKit
        || /Android|Mobile|Tablet/i.test(navigator.userAgent)
        || Boolean(navigator.userAgentData && navigator.userAgentData.mobile);

    return {pluginUrl, replaceLegacyNodeUrl, defaultConfig, stringKeys, config, isIPadWebKit, isMobileOrTablet};
});
