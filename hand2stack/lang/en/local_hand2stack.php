<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * lang en local hand2stack.php for Hand2STACK.
 *
 * @package    local_hand2stack
 * @copyright  2026 Phoebe Huang
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['pluginname'] = 'Hand2STACK';

$string['enabled'] = 'Enable Hand2STACK';
$string['enabled_desc'] = 'Enable or disable the Hand2STACK plugin.';

$string['mathpixappid'] = 'Mathpix App ID';
$string['mathpixappid_desc'] = 'The Mathpix application ID used by the Moodle plugin backend.';

$string['mathpixappkey'] = 'Mathpix App Key';
$string['mathpixappkey_desc'] = 'The Mathpix application key. This is stored in Moodle settings and is never sent to the browser.';
$string['recognizer'] = 'Recognition backend';
$string['recognizer_desc'] = 'The service that turns learners\' handwriting and photos into mathematics. A quiz uses it unless its settings page chooses another. Do not change it while a study is running: learners in one study would be recognised by different services. Only the chosen backend\'s settings are shown below; the others keep their saved values.';
$string['recognizer_help'] = 'The service that turns handwriting and photos into mathematics for this quiz. Keep one backend for the whole of a study, so every learner\'s work is recognised the same way; the choice is locked once learners have attempted the quiz. Only backends whose API key the administrator has entered are listed.';
$string['recognizer_notconfigured'] = '{$a} (not configured: recognition fails)';
$string['recognizer_sitedefault'] = 'Site default ({$a})';
$string['recognizerforce'] = 'Use this backend on every quiz';
$string['recognizerforce_desc'] = 'Ignore the backend chosen on each quiz\'s settings page and recognise everything with the backend above. The quizzes\' own choices are kept and apply again when this is turned off.';
$string['recognizerforced'] = 'The site administrator has set every quiz to use {$a}.';
$string['recognizer_mathpix'] = 'Mathpix';
$string['recognitionheading'] = 'Recognition';

$string['maxfilesize'] = 'Maximum image size';
$string['maxfilesize_desc'] = 'Maximum upload image size in MB.';
$string['ratelimit'] = 'Recognition requests per minute';
$string['ratelimit_desc'] = 'Maximum paid image or handwriting recognition requests per user per minute. Use 0 to keep the safe default of 20. The limit counts every backend together; a Claude or DeepSeek request costs more than a Mathpix one, so also set a spending limit with each provider.';

$string['enablemobile'] = 'Enable mobile upload';
$string['enablemobile_desc'] = 'Allow users to upload mathematical expression images from a mobile device using a QR code.';
$string['mobilebaseurl'] = 'Mobile public base URL';
$string['mobilebaseurl_desc'] = 'Usually leave this empty to use the Moodle site URL automatically, including any subdirectory such as /projects. Set it only when phones must use a different externally reachable Moodle base URL.';

$string['uploadbtn'] = 'Upload math image';
$string['mobileuploadbtn'] = 'Mobile Math Upload';
$string['camerabtn'] = 'Take a photo';
$string['uploading'] = 'Recognizing...';
$string['recognizefailed'] = 'Recognition failed.';
$string['requestfailed'] = 'The request could not be completed. Please try again or contact the administrator.';
$string['ratelimitexceeded'] = 'Too many recognition requests. Please wait a minute and try again.';
$string['taskcleanupexpiredsessions'] = 'Delete expired Hand2STACK sessions';
$string['invalidfiletype'] = 'Invalid file type. Please upload a JPG, PNG, or WebP image.';
$string['filetoolarge'] = 'The uploaded image is too large.';
$string['emptyuploadedfile'] = 'The uploaded image is empty.';
$string['invalidimagecontents'] = 'The uploaded file could not be decoded as a valid image.';
$string['imagedimensionstoolarge'] = 'The uploaded image dimensions are too large.';
$string['imagevalidationunavailable'] = 'Server-side image validation is unavailable. PHP Fileinfo and GD are required.';
$string['unsupportedserverimageformat'] = 'This server cannot decode the uploaded image format. Please upload a JPG or PNG image.';
$string['missingmathpixcredentials'] = 'Mathpix App ID or App Key is not configured.';
$string['invaliduploadedfile'] = 'The uploaded file is invalid.';
$string['curlrequired'] = 'The PHP cURL extension is required.';
$string['mathpixrequestfailed'] = 'The Mathpix request failed.';
$string['mathpixinvalidresponse'] = 'Mathpix returned an invalid response.';
$string['pluginnotenabled'] = 'Hand2STACK is disabled.';
$string['mobilenotenabled'] = 'Mobile upload is disabled.';
$string['sessionexpired'] = 'This mobile upload session has expired.';
$string['mobileuploadinstructions'] = 'Take a photo of a mathematical expression. The result will be sent back to the Moodle page that created this session.';
$string['mobileuploadcomplete'] = 'Upload complete. You can return to the original Moodle page.';
$string['nofilechosen'] = 'Please choose an image first.';
$string['takephoto'] = 'Take photo';
$string['usethisphoto'] = 'Use this photo';
$string['recognizedresults'] = 'Recognized results';
$string['selectanswer'] = 'Select or edit a result before inserting it into STACK.';
$string['recognizedworking'] = 'Recognized mathematical working. Review or edit it before inserting:';
$string['selectpart'] = 'Click a symbol, or drag across the formula to select a range.';
$string['recommendedanswer'] = 'Suggested';
$string['edited'] = 'Edited';
$string['restoreocr'] = 'Restore OCR result';
$string['stackpreview'] = 'STACK input preview:';
$string['convertedstack'] = 'Converted for STACK:';
$string['originalwork'] = 'Original work';
$string['confirmrecognition'] = 'Review recognized content';
$string['freetextworkflow'] = 'Photo / iPad handwriting → Free text';
$string['recognizedfullanswer'] = 'Complete recognized answer · editable';
$string['freetexthelp'] = 'Edit text directly; formulas use ASCII math markers. Paragraphs and line breaks are preserved.';
$string['editedhighlighthelp'] = 'Blue text shows your changes.';
$string['directsubmithelp'] = 'Edits here are used directly as your Free-text answer.';
$string['zoomin'] = 'Zoom in';
$string['zoomout'] = 'Zoom out';
$string['resetzoom'] = 'Reset zoom';
$string['dragimage'] = 'Drag to inspect the enlarged image';
$string['insertanswer'] = 'Insert into answer';
$string['rawlatex'] = 'LaTeX';
$string['recognizedformat'] = 'Editable';
$string['asciimath'] = 'ASCII';
$string['lineprefix'] = 'Line';
$string['creatingmobilesession'] = 'Creating mobile upload session...';
$string['waitingmobileupload'] = 'Waiting for mobile upload...';
$string['textline'] = 'text';
$string['mobilescantip'] = 'Scan the QR code with your phone, log in if needed, and upload the image.';
$string['mobilesessionnotcreated'] = 'Session not created';
$string['mobilelocalhostwarning'] = 'This QR code uses localhost, which only works on this computer. For phone upload, open Moodle using a network-accessible site URL or set Mobile public base URL in the plugin settings.';
$string['mobileuploadreceived'] = 'Successfully received mobile result. You can upload another photo with the same QR code.';
$string['mobileuploadexpired'] = 'This mobile upload session has expired.';
$string['mobileuploadtimeout'] = 'Timeout waiting for result. Please create a new session.';
$string['mobilesessionfailed'] = 'Failed to create mobile session:';
$string['handwritebtn'] = 'Handwrite math';
$string['handwriteinstructions'] = 'Write with Apple Pencil, a stylus, or a mouse. Fingers do not write, so a resting hand leaves no marks. To scroll, drag outside the writing area.';
$string['resizehandwriting'] = 'Drag to resize the writing area';
$string['draw'] = 'Pen';
$string['eraser'] = 'Eraser';
$string['extractedfromworking'] = 'Extracted from your working';
$string['anchornotfound'] = 'Could not find {$a} in the recognized working. Please enter it manually.';
$string['filledfromlastline'] = 'No line starting with {$a} was found, so this was filled from the last line of your working. Please check it.';
$string['anchorconvertfailed'] = 'Found {$a} in the recognized working, but could not convert it. Please enter it manually.';
$string['fallbackconvertfailed'] = 'Could not read {$a->label} from the last line {$a->line}. Please enter it manually.';
$string['pensize'] = 'Pen size';
$string['penthin'] = 'Thin pen';
$string['penmedium'] = 'Medium pen';
$string['penthick'] = 'Thick pen';
$string['undo'] = 'Undo';
$string['clear'] = 'Clear';
$string['recognizestrokes'] = 'Recognize handwriting';
$string['nostrokes'] = 'Write an expression first.';
$string['uploadingimage'] = 'Uploading image...';
$string['elapsedseconds'] = '{$a} s';
$string['recognitionslow'] = 'This is taking longer than usual. Recognition is still running; the page has not frozen.';
$string['cancelrecognition'] = 'Cancel';
$string['recognitioncancelled'] = 'Recognition cancelled.';
$string['recognitiontimedout'] = 'The recognition service did not answer in time. Please try again.';
$string['invalidstrokes'] = 'The handwriting stroke data is invalid.';
$string['emptylatex'] = 'The selected expression is empty.';
$string['invalidstackexpression'] = 'The edited expression could not be converted into valid STACK input. Please check the expression and try again.';
$string['stackvalidationunavailable'] = 'STACK input validation is unavailable on this server.';
$string['conversioninprogress'] = 'Converting and validating...';
$string['pollingfailed'] = 'The mobile connection was interrupted. Retrying...';
$string['privacy:metadata:mathpix'] = 'Uploaded images and handwriting strokes are sent to Mathpix for mathematical expression recognition.';
$string['privacy:metadata:mathpix:image'] = 'The mathematical expression image uploaded by the user.';
$string['privacy:metadata:mathpix:strokes'] = 'The handwriting coordinates captured from the user\'s pen or mouse.';
$string['privacy:metadata:session'] = 'Temporary mobile upload sessions and recognition results.';
$string['privacy:metadata:session:userid'] = 'The user who created the mobile upload session.';
$string['privacy:metadata:session:rawlatex'] = 'The raw LaTeX returned by Mathpix.';
$string['privacy:metadata:session:rawascii'] = 'The AsciiMath returned by Mathpix.';
$string['privacy:metadata:session:stack'] = 'The STACK expression generated from the raw LaTeX.';
$string['privacy:metadata:session:resulttext'] = 'The recognized result returned to the Moodle page.';
$string['privacy:metadata:session:timecreated'] = 'The time when the mobile upload session was created.';
$string['privacy:metadata:session:timemodified'] = 'The time when the mobile upload session was last modified.';
$string['privacy:metadata:session:expiresat'] = 'The time when the mobile upload session expires.';
$string['privacy:metadata:session:sessionid'] = 'The random ID that links the QR code to this session.';
$string['privacy:metadata:session:status'] = 'Whether the session is waiting for an upload or holds a result.';
$string['privacy:metadata:session:lines'] = 'The review rows computed from the recognised work, returned to the Moodle page.';
$string['privacy:metadata:session:rawtext'] = 'The complete document text returned by Mathpix, including prose.';
$string['privacy:metadata:session:recognizer'] = 'The recognition backend that recognised the upload.';
$string['invalidevents'] = 'The research event batch is invalid.';
$string['finishlockbusy'] = 'Another request is ending the same question. The task will try again later.';
$string['hand2stack:researchparticipant'] = 'Take part in Hand2STACK research logging';
$string['hand2stack:exportlogs'] = 'Download the Hand2STACK research log';
$string['hand2stack:use'] = 'Use Hand2STACK handwriting and image input';
$string['cachedef_ratelimit'] = 'Hand2STACK recognition request counts per user';
$string['researchheading'] = 'Research event logging';
$string['researchheading_desc'] = 'Records pseudonymised interaction events (recognition, edits, validation, insertion, submission and feedback) for consenting participants. Events are recorded only for users who hold the "Take part in Hand2STACK research logging" capability in the quiz context; site administrators are not included automatically. Images and handwriting coordinates are never stored.';
$string['researchlogging'] = 'Enable research event logging';
$string['researchlogging_desc'] = 'Off by default. Turn on only on sites or periods covered by an approved study protocol.';
$string['researchstudyid'] = 'Study ID';
$string['researchstudyid_desc'] = 'Identifier stored with every event, for example pilot2026a. Logging stays off while this is empty. Pseudonymous participant IDs are different for each study ID.';
$string['privacy:metadata:event'] = 'Research interaction events recorded for consenting study participants.';
$string['privacy:metadata:event:anonuserid'] = 'A pseudonymous participant ID derived from the user ID and the study ID with a site secret.';
$string['privacy:metadata:event:userid'] = 'The user who made the event, stored only when the quiz logs identified (everyday use).';
$string['privacy:metadata:event:identified'] = 'Whether the event was logged identified (everyday use) or pseudonymised (study).';
$string['privacy:metadata:event:usageid'] = 'The question attempt the event belongs to.';
$string['privacy:metadata:event:eventtype'] = 'The kind of interaction, such as recognition, edit, validation or submission.';
$string['privacy:metadata:event:clienttime'] = 'The time the interaction happened in the browser.';
$string['privacy:metadata:event:payload'] = 'Details of the interaction, such as recognized text, the expression before and after an edit, validation results and observed feedback.';
$string['privacy:metadata:event:studyid'] = 'The study the event belongs to.';
$string['privacy:metadata:event:traceid'] = 'A random ID grouping the events of one question across page loads.';
$string['privacy:metadata:event:pageid'] = 'A random ID of the page load the event came from.';
$string['privacy:metadata:event:eventseq'] = 'The order of the event within its trace.';
$string['privacy:metadata:event:slot'] = 'The question slot within the attempt.';
$string['privacy:metadata:event:inputname'] = 'The STACK answer field the event concerns.';
$string['privacy:metadata:event:modality'] = 'How the answer was entered: upload, camera, handwriting, mobile or typing.';
$string['privacy:metadata:event:studycondition'] = 'The study condition of the quiz the answer belongs to: keyboard or Hand2STACK.';
$string['privacy:metadata:event:questionid'] = 'The question the event concerns.';
$string['privacy:metadata:event:elapsedms'] = 'The time since the previous event of the trace.';
$string['privacy:metadata:event:servertime'] = 'The time the server received the event.';
$string['privacy:metadata:event:eventid'] = 'A random ID of the event, used to store it only once.';
$string['privacy:metadata:event:qbankentryid'] = 'The question bank entry of the question the event concerns.';
$string['privacy:metadata:event:questionversion'] = 'The version of the question the event concerns.';
$string['privacy:metadata:event:pluginversion'] = 'The Hand2STACK version that recorded the event.';
$string['privacy:metadata:event:schemaversion'] = 'The version of the event format.';
$string['inputmode'] = 'Input mode';
$string['inputmode_help'] = 'How Hand2STACK appears in this quiz.

* Normal: the Hand2STACK buttons are shown.
* Record only, no buttons: the quiz looks like plain STACK, but consenting research participants\' typing is still recorded. Use this for a study\'s keyboard condition.
* Off: as if Hand2STACK were not installed. No buttons and nothing is recorded.

Each recorded event keeps the condition it was made under (keyboard or Hand2STACK). The mode cannot be changed once students have attempted the quiz.';
$string['inputmode_normal'] = 'Normal (show buttons)';
$string['inputmode_logonly'] = 'Record only, no buttons (keyboard condition)';
$string['inputmode_off'] = 'Off (no buttons, nothing recorded)';
$string['inputmodelocked'] = 'Students have already attempted this quiz, so the input mode and log identity can no longer be changed.';
$string['logidentity'] = 'Log identity';
$string['logidentity_help'] = 'Whether the research events of this quiz show who made them.

* Pseudonymised (study): learners appear only as the study pseudonym. Use this for an experiment whose protocol does not allow names or user ids.
* Identified (everyday use): each event also keeps the Moodle user id, and the downloaded log shows the user id, username, ID number and full name.

Events are recorded only for users with the research participant capability, either way. The setting cannot be changed once students have attempted the quiz.';
$string['logidentity_pseudonymous'] = 'Pseudonymised (study)';
$string['logidentity_identified'] = 'Identified (everyday use)';
$string['exportlogs'] = 'Hand2STACK log';
$string['exportlogs_desc'] = 'Download the research events recorded here, one row per event. Learners appear as the study pseudonym (anonuserid) and attempts as anonattemptid; usage ids are never included. Events from a quiz whose log identity is Identified (everyday use) also have the user id, username, ID number and full name; for pseudonymised events those columns are empty. Each row also has the quiz, the study condition (keyboard or hand2stack) and the question\'s final state and mark.';
$string['exportformathint'] = 'For analysis, prefer CSV or JSON. A spreadsheet cell holds at most 32,767 characters, so Excel and ODS may cut a long payload.';
$string['exportlogsadmin'] = 'Hand2STACK research log';
$string['exportnoevents'] = 'No research events have been recorded here yet.';
$string['exportallcourses'] = 'All courses and question previews';
$string['exporteventcount'] = '{$a} events';
$string['exportdownload'] = 'Download the log as';
$string['recognizer_claude'] = 'Claude (Anthropic)';
$string['claudeapikey'] = 'Anthropic API key';
$string['claudeapikey_desc'] = 'The key for the Anthropic API. It is stored in Moodle settings and never sent to the browser. Anthropic does not use API inputs to train its models by default; check your organisation\'s data retention terms before a study.<details><summary>How Claude is used</summary><p>Claude reads each image and transcribes it, without correcting the learner\'s work. Its AsciiMath is used only for the Free-text working; the answer rows are reviewed through the LaTeX conversion. Handwriting is sent as a picture of the strokes.</p></details>';
$string['claudemodel'] = 'Claude model';
$string['claudemodel_desc'] = 'The model ID, for example claude-opus-5-5. Keep one model for the whole of a study.';
$string['claudeeffort'] = 'Effort';
$string['claudeeffort_desc'] = 'How much the model reasons before answering. Higher effort is slower and costs more.';
$string['claudeeffort_low'] = 'Low';
$string['claudeeffort_medium'] = 'Medium';
$string['claudeeffort_high'] = 'High';
$string['claudetimeout'] = 'Claude timeout (seconds)';
$string['claudetimeout_desc'] = 'How long to wait for Claude before giving up. Claude usually takes longer than Mathpix. If the web server or a reverse proxy in front of Moodle gives up sooner (often after 60 seconds), set this below that, or the learner gets that server\'s error instead of Claude\'s.';
$string['generalheading'] = 'General';
$string['missingclaudecredentials'] = 'The Anthropic API key is not configured.';
$string['clauderequestfailed'] = 'The Claude request failed.';
$string['claudeinvalidresponse'] = 'Claude returned an invalid response.';
$string['clauderefused'] = 'Claude declined to transcribe this image.';
$string['gdrequired'] = 'The PHP GD extension is required to send handwriting to this recognition backend.';
$string['privacy:metadata:claude'] = 'When Claude is the recognition backend, uploaded images and pictures of handwriting strokes are sent to Anthropic for transcription.';
$string['privacy:metadata:claude:image'] = 'The mathematical expression image uploaded by the user.';
$string['privacy:metadata:claude:strokes'] = 'A picture drawn from the handwriting captured from the user\'s pen or mouse.';
$string['recognizer_deepseek'] = 'DeepSeek';
$string['deepseekapikey'] = 'DeepSeek API key';
$string['deepseekapikey_desc'] = 'The key for the DeepSeek API. It is stored in Moodle settings and never sent to the browser. Learners\' images are processed on DeepSeek\'s servers: check that your ethics approval and data protection rules allow this before a study.<details><summary>How DeepSeek is used</summary><p>DeepSeek receives the same transcription instructions as Claude. Its AsciiMath is used only for the Free-text working; the answer rows are reviewed through the LaTeX conversion. Handwriting is sent as a picture of the strokes.</p></details>';
$string['deepseekmodel'] = 'DeepSeek model';
$string['deepseekmodel_desc'] = 'The model ID. It must accept images; deepseek-flash does. Keep one model for the whole of a study.';
$string['deepseektimeout'] = 'DeepSeek timeout (seconds)';
$string['deepseektimeout_desc'] = 'How long to wait for DeepSeek before giving up. If the web server or a reverse proxy in front of Moodle gives up sooner (often after 60 seconds), set this below that.';
$string['missingdeepseekcredentials'] = 'The DeepSeek API key is not configured.';
$string['deepseekrequestfailed'] = 'The DeepSeek request failed.';
$string['deepseekinvalidresponse'] = 'DeepSeek returned an invalid response.';
$string['deepseekrefused'] = 'DeepSeek declined to transcribe this image.';
$string['privacy:metadata:deepseek'] = 'When DeepSeek is the recognition backend, uploaded images and pictures of handwriting strokes are sent to DeepSeek for transcription.';
$string['privacy:metadata:deepseek:image'] = 'The mathematical expression image uploaded by the user.';
$string['privacy:metadata:deepseek:strokes'] = 'A picture drawn from the handwriting captured from the user\'s pen or mouse.';
$string['recognizer_openai'] = 'OpenAI (GPT)';
$string['openaiapikey'] = 'OpenAI API key';
$string['openaiapikey_desc'] = 'The key for the OpenAI API. It is stored in Moodle settings and never sent to the browser. Requests set store: false, so OpenAI keeps no conversation state; OpenAI does not use API inputs to train its models by default. Check your ethics approval and data protection rules before a study.<details><summary>How GPT is used</summary><p>GPT receives the same transcription instructions as Claude and answers in a fixed JSON schema. Its AsciiMath is used only for the Free-text working; the answer rows are reviewed through the LaTeX conversion. Handwriting is sent as a picture of the strokes.</p></details>';
$string['openaimodel'] = 'OpenAI model';
$string['openaimodel_desc'] = 'The model ID, for example gpt-6.1-terra. Current GPT models accept images. Keep one model for the whole of a study.';
$string['openaieffort'] = 'Reasoning effort';
$string['openaieffort_desc'] = 'How much the model reasons before answering. Higher effort is slower and costs more.';
$string['openaitimeout'] = 'OpenAI timeout (seconds)';
$string['openaitimeout_desc'] = 'How long to wait for OpenAI before giving up. If the web server or a reverse proxy in front of Moodle gives up sooner (often after 60 seconds), set this below that.';
$string['missingopenaicredentials'] = 'The OpenAI API key is not configured.';
$string['openairequestfailed'] = 'The OpenAI request failed.';
$string['openaiinvalidresponse'] = 'OpenAI returned an invalid response.';
$string['openairefused'] = 'OpenAI declined to transcribe this image.';
$string['privacy:metadata:openai'] = 'When OpenAI is the recognition backend, uploaded images and pictures of handwriting strokes are sent to OpenAI for transcription.';
$string['privacy:metadata:openai:image'] = 'The mathematical expression image uploaded by the user.';
$string['privacy:metadata:openai:strokes'] = 'A picture drawn from the handwriting captured from the user\'s pen or mouse.';
$string['recognizer_gemini'] = 'Google Gemini';
$string['geminiapikey'] = 'Gemini API key';
$string['geminiapikey_desc'] = 'The key for the Gemini API. It is stored in Moodle settings and never sent to the browser. Google may use what is sent with a free-tier key to improve its products; use a key from a paid (billing-enabled) project for learners\' work, and check your ethics approval and data protection rules before a study.<details><summary>How Gemini is used</summary><p>Gemini receives the same transcription instructions as Claude and answers in a JSON schema. Its AsciiMath is used only for the Free-text working; the answer rows are reviewed through the LaTeX conversion. Handwriting is sent as a picture of the strokes.</p></details>';
$string['geminimodel'] = 'Gemini model';
$string['geminimodel_desc'] = 'The model ID, for example gemini-4-hydrogen. It must accept images. Keep one model for the whole of a study.';
$string['geminitimeout'] = 'Gemini timeout (seconds)';
$string['geminitimeout_desc'] = 'How long to wait for Gemini before giving up. If the web server or a reverse proxy in front of Moodle gives up sooner (often after 60 seconds), set this below that.';
$string['missinggeminicredentials'] = 'The Gemini API key is not configured.';
$string['geminirequestfailed'] = 'The Gemini request failed.';
$string['geminiinvalidresponse'] = 'Gemini returned an invalid response.';
$string['geminirefused'] = 'Gemini declined to transcribe this image.';
$string['privacy:metadata:gemini'] = 'When Gemini is the recognition backend, uploaded images and pictures of handwriting strokes are sent to Google for transcription.';
$string['privacy:metadata:gemini:image'] = 'The mathematical expression image uploaded by the user.';
$string['privacy:metadata:gemini:strokes'] = 'A picture drawn from the handwriting captured from the user\'s pen or mouse.';
$string['recognizer_custom'] = 'Custom (OpenAI-compatible)';
$string['customname'] = 'Display name';
$string['customname_desc'] = 'How this service is named in the backend lists and on quiz settings pages, for example "Qwen on our GPU server". Empty: "Custom (OpenAI-compatible)".';
$string['customurl'] = 'Endpoint URL';
$string['customurl_desc'] = 'The full Chat Completions URL of an OpenAI-compatible service, ending in /chat/completions. Learners\' images are sent to this address: a server you run keeps them on your own hardware; a hosted service processes them on its servers, so check your ethics approval and data protection rules before a study.<details><summary>Examples and network settings</summary><ul><li>Ollama: <code>http://localhost:11434/v1/chat/completions</code> (from a Moodle running in Docker: <code>http://host.docker.internal:11434/v1/chat/completions</code>)</li><li>LM Studio: <code>http://localhost:1234/v1/chat/completions</code></li><li>vLLM: <code>http://your-server:8000/v1/chat/completions</code></li><li>OpenRouter: <code>https://openrouter.ai/api/v1/chat/completions</code></li><li>Groq: <code>https://api.groq.com/openai/v1/chat/completions</code></li></ul><p>Moodle blocks local and private addresses, and ports other than 80 and 443, by default. For a server on this machine or your network, remove its address from "cURL blocked hosts list" and add its port to "cURL allowed ports list" under Site administration &gt; General &gt; Security &gt; HTTP security.</p></details>';
$string['custommodel'] = 'Model';
$string['custommodel_desc'] = 'The model name as the service knows it, for example qwen2.5vl:7b in Ollama or the model\'s full ID on a hosted service. It must accept images. Keep one model for the whole of a study.';
$string['customapikey'] = 'API key';
$string['customapikey_desc'] = 'Leave empty for a local server that needs no key (Ollama, LM Studio). The key is stored in Moodle settings and never sent to the browser.';
$string['customauthheader'] = 'API key header';
$string['customauthheader_desc'] = 'The request header that carries the key. Authorization sends "Authorization: Bearer &lt;key&gt;", which most services expect; any other name sends "&lt;name&gt;: &lt;key&gt;", for example api-key for Azure OpenAI.';
$string['customformat'] = 'JSON output';
$string['customformat_desc'] = 'How the service is asked to answer in JSON. JSON mode works with most OpenAI-compatible services.<details><summary>Which one to choose</summary><ul><li>JSON schema is the most reliable where the service and model support it (OpenAI, vLLM, recent Ollama).</li><li>JSON mode works with most OpenAI-compatible services.</li><li>Choose prompt only if the service rejects response_format. The reply is then read leniently: code fences, &lt;think&gt; blocks and text around the JSON are ignored.</li></ul></details>';
$string['customformat_json_schema'] = 'JSON schema (response_format json_schema)';
$string['customformat_json_object'] = 'JSON mode (response_format json_object)';
$string['customformat_prompt'] = 'Prompt only (no response_format)';
$string['customreasoning'] = 'Reasoning';
$string['customreasoning_desc'] = 'Sent as reasoning_effort. A thinking model can spend the whole token limit thinking and return no transcription; "None" turns thinking off on services that accept it, such as Ollama, and is much faster. Leave "Not sent" for a service that rejects the parameter.';
$string['customreasoning_unset'] = 'Not sent';
$string['customreasoning_none'] = 'None (no thinking)';
$string['customreasoning_low'] = 'Low';
$string['customreasoning_medium'] = 'Medium';
$string['customreasoning_high'] = 'High';
$string['custommaxtokens'] = 'Maximum output tokens';
$string['custommaxtokens_desc'] = 'The longest answer the model may write. A long page of working needs a few thousand; a reasoning model needs more for its thinking.';
$string['customtimeout'] = 'Timeout (seconds)';
$string['customtimeout_desc'] = 'How long to wait for the service before giving up. A local model on modest hardware can take a minute or more. If the web server or a reverse proxy in front of Moodle gives up sooner (often after 60 seconds), set this below that.';
$string['missingcustomconfig'] = 'The custom recognition service is not configured: it needs an endpoint URL and a model.';
$string['customrequestfailed'] = 'The request to the custom recognition service failed.';
$string['custominvalidresponse'] = 'The custom recognition service returned an invalid response.';
$string['customrefused'] = 'The custom recognition service declined to transcribe this image.';
$string['customurlblocked'] = 'Moodle\'s HTTP security settings block the custom recognition service\'s address or port.';
$string['privacy:metadata:custom'] = 'When the custom backend is the recognition backend, uploaded images and pictures of handwriting strokes are sent to the endpoint the administrator configured, for transcription.';
$string['privacy:metadata:custom:image'] = 'The mathematical expression image uploaded by the user.';
$string['privacy:metadata:custom:strokes'] = 'A picture drawn from the handwriting captured from the user\'s pen or mouse.';
