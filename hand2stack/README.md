# Hand2STACK

**Multimodal Input for STACK**

Hand2STACK is a Moodle local plugin that adds multimodal mathematical expression input support for STACK questions.

The plugin calls its recognition backend (Mathpix by default; Claude, OpenAI, Google Gemini, DeepSeek or an OpenAI-compatible service as configured) directly from Moodle PHP. A separate Node.js service, external recognizer API, port `3001`, `pm2`, or `systemd` process is not required for normal deployment.

The current interaction is designed as a human-in-the-loop confirmation step. The plugin recognizes the full image, structures mathematical candidate lines without treating any candidate as the answer, and lets the student choose or refine what to insert. Free-text STACK extractors continue to receive the complete working.

## Quick Installation for Moodle Administrators

Requirements:

- Moodle 4.4 or later.
- PHP cURL, Fileinfo, and GD extensions.
- PHP intl extension (recommended): without it, full-width characters typed on a Japanese keyboard, such as `ｘ＝３`, are not folded to `x=3` when a learner edits a recognized answer.
- A working Moodle cron that runs every minute.
- Outbound HTTPS access to the recognition backend's API, such as `api.mathpix.com` for Mathpix.

Installation:

1. Open the latest GitHub Release and download `hand2stack-vX.Y.Z.zip` from **Assets**. Do not use GitHub's automatically generated "Source code" archives.
2. In Moodle, open `Site administration > Plugins > Install plugins` and upload the ZIP.
3. Complete the installation from `Site administration > Notifications`.
4. Open `Site administration > Plugins > Local plugins > Hand2STACK`.
5. Enable the plugin, choose the `Recognition backend` (Mathpix by default) and enter its credentials.
6. Leave `Mobile public base URL` empty for normal deployments, including Moodle installations under paths such as `/projects`.
7. Purge Moodle caches, then open a STACK question preview or quiz attempt and verify image upload, handwriting, recognition, and answer insertion.

Upgrading from 0.3.x uses the same procedure: upload the new Release ZIP and complete the Moodle notification/upgrade page. Existing plugin settings are retained.

If Moodle reports that the destination directory already exists and ZIP upgrades are disabled, the administrator can replace `local/hand2stack` with the folder from the Release ZIP, then visit `Site administration > Notifications`. Back up the existing folder first; never copy `node_modules` to the server.

Migrating from 0.2.x is a component migration rather than an ordinary upgrade. Disable the legacy plugin without uninstalling it, install the new ZIP, verify that its settings were copied, enable the new plugin, and only then uninstall and remove `local/stackinputhelper`. Temporary mobile-upload sessions are not migrated.

## Features

- Adds an upload button near visible STACK answer inputs.
- Sends uploaded images from Moodle PHP to Mathpix.
- Displays multi-line recognition results instead of immediately submitting a single OCR result.
- Detects STACK free-text inputs and preserves all recognized lines as editable displayed AsciiMath.
- Hides an optional STACK textarea named `process` (or `processN`) and keeps it synchronized with the recognized mathematical steps, while excluding prose and synthetic summaries.
- Keeps the Free-text review compact by showing the original work and one complete editable transcription, without a redundant candidate list.
- Preserves complete Mathpix document text, including prose and every mathematical line, across mobile-upload polling.
- Shows the uploaded source image beside free-text recognition with zoom, reset, and drag inspection.
- Keeps the review panel and the source image of each Free-text answer after Check, Next, or Save, with the learner's corrections still marked, and puts unsubmitted working back after a plain reload. On the quiz review page, and under a Free-text answer locked after Check, the source image is shown below the answer.
- Filling sibling STACK fields from labelled results such as `f(2)=...` through their syntax hints is paused (see below).
- Classifies recognized lines as text, equation, expression, approximation, or condition without inferring which is the answer.
- Preserves approximate values as normalized candidates with an `approximate` relation instead of discarding them.
- Lets users choose a different line, drag-select part of a line, or edit the selected recognized ASCII expression.
- Lets users correct each recognized ASCII line directly, marks changed lines, and restores the original OCR value on request.
- Shows recognized LaTeX as matching read-only rows instead of one combined debug-style value.
- Preserves surrounding Japanese/English text in the review display while converting only the selected mathematical answer to STACK syntax.
- Converts Mathpix LaTeX output to STACK/Maxima-friendly syntax.
- Validates edited algebraic expressions with STACK's parser and inserts only the confirmed STACK expression into the answer field.
- Prevents older asynchronous recognition requests from replacing newer results.
- Applies a configurable per-user recognition request limit.
- Supports QR-code mobile upload using a Moodle-managed temporary session and Moodle's local QR generator.
- Stores Mathpix App ID and App Key in Moodle admin settings, not in browser JavaScript.
- Optionally records research interaction events for consenting participants, pseudonymised for a study or identified for everyday use (see [Research Event Logging](#research-event-logging)).

## Recognition Review Workflow

When a student uploads an image containing several lines, for example:

```text
x^2 + 2x + 1 = 0
(x + 1)^2 = 0
x + 1 = 0
x = -1
```

the plugin displays each recognized line separately and waits for the student to select one. The selected line is then converted to STACK syntax in the editable preview before insertion. A candidate is never treated as an answer merely because it is the last line.

For a STACK 4.13 or later free-text input, the workflow changes automatically: the plugin keeps the complete Mathpix document, writes each delimited formula in the AsciiMath Mathpix returns for it while retaining surrounding prose (a displayed formula as an `[[ascii]]` block, one row per line, and a row that opens with prose, such as `Answer: 4`, outside the block, where STACK's `[[extractor]]` finds it), and presents the source image beside one editable transcription. Edits remain synchronized with the hidden STACK answer field; no answer-line selector is shown. Algebraic inputs continue to use the line-selection workflow above.

Lay out a Free-text question with the input, its validation and any `[[ascii]]` preview one after another, not inside STACK's side-by-side `<div class="free-text-container">`:

```
[[input:ans1]] [[validation:ans1]]

[[ascii input="ans1"]][[/ascii]]
```

The plugin's buttons and review panel follow the input, and the preview follows them. The side-by-side container pairs the input with its preview, but after recognition the plugin hides the input and the learner edits in the review panel, so the preview is left alone in a narrow column. If a question does use the container, the buttons, the handwriting canvas and the review panel are placed before it, so the page still reads handwriting, recognition, then STACK's rendering. The preview itself is never moved: it is an iframe that STACK sizes and connects to the input, and moving it in the page would reload it.

When the same question also contains short algebraic inputs, each of them has its own Upload, Handwrite and Mobile buttons, like any other input. Filling them from labelled lines of the Free-text working, matched by their syntax hints such as `f(2)=`, is paused: on handwritten working the match was unreliable, for example with numbered rows, prose before the label or `f'(x)`. The code stays in the plugin (`autofill` in `amd/src/config.js`, off by default) and may return with a per-question setting that lets the question author choose which inputs are filled.

If the OCR result contains natural language such as `Therefore, x = -1`, the review display keeps the text visible so the student can understand the recognition result. The STACK preview extracts the mathematical part, for example `x=-1`.

## Installation

The plugin requires Moodle 4.4 or later. An administrator can install it directly from the installable ZIP attached to a GitHub Release; cloning the repository on the Moodle server is not required.

Install a zip whose root folder is exactly:

```text
hand2stack/
```

from:

```text
Site administration > Plugins > Install plugins
```

Alternatively, copy this folder to:

```text
moodle/local/hand2stack
```

Then visit Moodle as an administrator:

```text
Site administration > Notifications
```

Follow the Moodle plugin installation or upgrade prompts.

## Configuration

Configure the plugin from:

```text
Site administration > Plugins > Local plugins > Hand2STACK
```

Required settings:

- `Recognition backend`: Mathpix (default), Claude (Anthropic), OpenAI (GPT), Google Gemini, DeepSeek, or Custom (OpenAI-compatible).
- The chosen backend's credentials: `Mathpix App ID` and `Mathpix App Key`, an API key for the others, or the endpoint URL and model for Custom. The page shows only the chosen backend's settings.

A teacher can choose another configured backend for one quiz on the quiz settings page, next to the input mode, until learners attempt it. `Use this backend on every quiz` applies the site's backend everywhere.

Optional settings:

- Enable/disable the helper.
- Maximum upload image size.
- Recognition requests allowed per user per minute.
- Enable/disable mobile upload.
- Mobile public base URL. Leave this empty for normal installations.
- Research event logging and Study ID (see below). Logging is off by default.

## Research Event Logging

Hand2STACK can record how learners move from recognition to submission, for educational research. It is disabled by default and records nothing unless all of the following hold:

1. **Enable research event logging** is turned on in the plugin settings.
2. **Study ID** is set (for example `pilot2026a`). Participant pseudonyms differ between study IDs.
3. The learner holds `local/hand2stack:researchparticipant` in the quiz context. No role has this capability by default, and site administrators are not included automatically. Grant it through a role assigned only to consenting participants.

For each question, the browser sends batches of events to `local/hand2stack/event.php`: task start (including the complete initial answer snapshot), recognition started and completed, candidate selection, edits (the value before and after each edit, not individual keystrokes), Hand2STACK and STACK validation, answer insertion, submission request and confirmation, the feedback actually rendered by STACK, revision, and task completion. Submission confirmation and feedback carry the triggering submission event ID, so repeated Check attempts remain distinguishable. Handwriting is summarised as counts and durations; coordinates and images are never stored.

### Keyboard condition

Each quiz's settings page has a **Hand2STACK** section with an **Input mode**:

| Input mode | Buttons | Events recorded | `studycondition` |
|---|---|---|---|
| Normal (the default) | shown | yes | `hand2stack` |
| Record only, no buttons | hidden | yes | `keyboard` |
| Off | hidden | no | none |

"Record only" is the keyboard condition of a study: the quiz looks like plain STACK, while typing, validation, submission and feedback are still recorded for participants. A Free-text question's hidden process input is still kept in sync. "Off" behaves as if the plugin were not installed. The mode cannot be changed once students have attempted the quiz (teacher previews do not count). Question previews outside a quiz always use Normal and record an empty `studycondition`.

Below the input mode, **Log identity** says whether the quiz's events show who made them:

| Log identity | Stored with each event | In the downloaded log |
|---|---|---|
| Pseudonymised (study), the default | the study pseudonym only | `anonuserid` |
| Identified (everyday use) | the pseudonym and the Moodle user id | also `userid`, `username`, `idnumber`, `fullname` |

Use Pseudonymised for an experiment whose protocol does not allow names or user ids, and Identified for everyday use of the log. The same participant capability is needed either way, question previews are never identified, and the setting is locked once students have attempted the quiz, like the input mode.

To counterbalance item sets and conditions, make one quiz per set and condition (for example A-keyboard, A-Hand2STACK, B-keyboard, B-Hand2STACK, all using the same questions) and show each to its groups with Moodle's access restrictions. A copied quiz starts as Normal and Pseudonymised, so set both after copying.

The server writes the condition onto each event when it arrives, from the quiz the attempt belongs to, so the browser cannot choose it and a mode changed later does not relabel events already recorded.

### Downloading the log

Teachers download a quiz's log from the quiz's **More** menu → **Hand2STACK log**. Site administrators can download a whole study, or one course of it, from **Site administration → Plugins → Local plugins → Hand2STACK research log**. Choose the study ID and a file format (CSV, Excel, JSON, ODS…).

The file has one row per event. Next to the event fields it has the course, quiz, `studycondition`, question name, and the question's final state, fraction and mark from Moodle's attempt data, so it can be analysed on its own. Learners appear as `anonuserid`; the usage id, which leads back to a learner through the quiz attempt, is replaced by an HMAC pseudonym `anonattemptid`. Only events from an Identified quiz also have the user id, username, ID number and full name; for pseudonymised events those columns are empty.

Downloading needs `local/hand2stack:exportlogs` in the quiz. Editing teachers and managers have it by default, so a teacher sees only the quizzes of their own courses; non-editing teachers can be given it.

Events are stored in the `local_hand2stack_event` table. The server checks every event again, accepts it only for the learner's own attempt, and fills in the question, question version, and plugin version itself. When a quiz attempt is submitted or abandoned, a task five minutes later ends the trace of each question that has events but no `task_finished` (a question on another page, a closed tab, an attempt submitted when time ran out) with a `task_finished` marked `"source": "server"`; it needs Moodle's cron. Clicking **Finish attempt…** does not end a trace, since the learner can return from the summary page and go on working; if the browser's own `task_finished` (from the review page) arrives after the server's, it replaces it. Learners are identified by an HMAC of the study ID and user ID, keyed by a site secret that is generated on installation and never sent to the browser. The secret is stored as the plugin setting `researchsecret` in Moodle's database. Keep it in your database backups: if it is lost or regenerated, earlier events can no longer be matched to their learners, so privacy exports and deletion requests no longer find them. Grades and official submissions remain in Moodle's own question attempt tables.

## Mobile Upload URL

For normal Moodle deployments, no network-specific setup is required. The mobile QR code uses the Moodle site URL configured in `$CFG->wwwroot`, including installations in a subdirectory. For example, a Moodle installed at `https://stack.example.edu/projects` automatically produces URLs below `https://stack.example.edu/projects/local/hand2stack/`.

Phones can only open the QR code if they can reach that Moodle URL. If a site is opened as `http://localhost:8000`, the phone will also see `localhost` and will try to connect to itself, not to the teacher's computer. In that case the plugin shows a warning instead of silently producing an unusable QR code.

For local development, use one of these options:

- Open Moodle through a hostname or IP address that the phone can reach on the same network.
- Set `Mobile public base URL` in the plugin settings to that reachable URL.
- Use a tunnel or reverse proxy URL if the phone is not on the same network.

For production Moodle plugin use, administrators should leave `Mobile public base URL` empty. It is an override intended only for unusual reverse-proxy or split-network setups where phones must use a different Moodle base URL. If it is used, it must include Moodle's subdirectory, for example `https://stack.example.edu/projects`.

## Lab Deployment Notes

For the ILAS Nagoya University STACK testing environment:

1. Download the installable ZIP attached to the GitHub Release and install it from `Site administration > Plugins > Install plugins`.
2. Complete Moodle database upgrade from `Site administration > Notifications`.
3. Leave `Mobile public base URL` empty; the `/projects` path is detected from Moodle automatically.
4. Choose the recognition backend and fill in its credentials in plugin settings.
5. Confirm the server cron runs every minute and purge Moodle caches.
6. Open a STACK question preview or quiz attempt page.
7. Upload a handwritten formula image and confirm the generated STACK expression.

## Privacy and Security

- Uploaded images, and handwriting drawn as an image or sent as strokes, go to the recognition backend the site or quiz uses: Mathpix, Anthropic, OpenAI, Google, DeepSeek, or the service an administrator configures. Each processes them on its own servers under its own terms; Google may use what a free-tier Gemini key sends to improve its products.
- Recognition credentials are used only by Moodle PHP backend code.
- Credentials are not exposed to browser JavaScript.
- Mobile upload sessions are temporary and expire automatically.
- Uploaded image files are not permanently stored by this plugin.
- To show the review panel again after Check, Next, or Save, the browser keeps the last recognition of each answer, and a downscaled JPEG of a Free-text answer's source image, in the tab's `sessionStorage`. It is never sent to the server and is cleared when the tab is closed. On a shared computer, learners should close the browser tab when they finish.
- Browser-provided filenames and MIME types are not trusted. Moodle verifies the actual file type, dimensions, and decodability before sending an image for recognition.

- Research event logging is off by default and limited to consenting participants. Its events use pseudonymous IDs, plus the Moodle user id only for quizzes set to Identified, are included in Moodle privacy exports, and are removed by privacy deletion requests.

Site administrators should confirm that the recognition backend complies with institutional privacy and data handling policies, and with any ethics approval before a study.

## Development

Install the pinned JavaScript build dependency, edit the AMD modules in `amd/src/`, rebuild them, and run the checks:

```bash
cd hand2stack
npm ci
npm run build
npm run check
```

`npm run build` minifies every module in `amd/src/` to the same path under `amd/build/` (`.min.js`) and removes built files whose source is gone. `npm run check` runs the JavaScript regression suite, which loads every source and built module, then rebuilds and fails if `amd/build/` differs from the committed files, as the release workflow does. Purge Moodle caches after changing the AMD modules. PHP files can be checked with:

```bash
find . -name '*.php' -print -exec php -l {} \;
```

Moodle's full PHPUnit environment installs and tests the STACK question type as well as Hand2STACK. Its initialization therefore requires a working STACK CAS configuration. If the Moodle PHP container is configured to execute local Maxima, the `maxima` command must exist there; a separately running Goemaxima service used by the normal Moodle site does not automatically configure the isolated PHPUnit environment. This requirement affects full Moodle/STACK test initialization, not Hand2STACK's normal runtime or its JavaScript tests.

PHPUnit tests are in `tests/converter/`, `tests/layout/` and `tests/research_logger_test.php`.

Where the code is:

```text
classes/ocr/                 recognition backends (classes/ocr/provider/) and the parsed response
classes/layout/              review rows and the Free-text working
classes/converter/           LaTeX and typed input to STACK syntax
classes/converter/rules/     one rule class per kind of notation
classes/local/               hooks, endpoint helpers, research logging
amd/src/main.js              entry point loaded on quiz and preview pages
amd/src/core/                requests, saved results, STACK inputs, research logging
amd/src/ui/                  buttons, panels, handwriting, formula selection
amd/src/modes/lines/         line-by-line review of an algebraic input
amd/src/modes/freetext/      review of a Free-text input's working
```

## Creating a Release

Update `version.php` and `CHANGELOG.md`, commit the change to `main`, and push a matching version tag:

```bash
git tag v0.7.0-alpha
git push origin v0.7.0-alpha
```

The GitHub Actions workflow then runs the JavaScript tests, rebuilds `amd/build/` and fails if it differs from the committed files, checks PHP syntax, and checks that the tag matches `$plugin->release` and that `$plugin->version` is greater than the previous tag's. It then creates a GitHub Release containing:

- a Moodle-installable ZIP whose root folder is `hand2stack/` (tests and Node build files are excluded through `.gitattributes`);
- a changelog generated from commits since the previous version tag;
- GitHub-generated release notes with merged pull requests and contributors.

The workflow refuses to publish if the tag does not match `$plugin->release` in `version.php`.

## Version

Current version:

```text
0.7.0-alpha
```
