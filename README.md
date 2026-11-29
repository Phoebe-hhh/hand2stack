# Hand2STACK

**Multimodal Input for STACK**

Hand2STACK is a Moodle local plugin that adds handwriting, image, and mobile-camera input to STACK answer fields. Students review the recognized mathematics before inserting the converted STACK/Maxima expression.

> **Current pilot release:** [v0.7.0-alpha](https://github.com/Phoebe-hhh/hand2stack/releases/tag/v0.7.0-alpha)

## Download

Moodle administrators should download the prepared plugin package from the release assets:

**[Download hand2stack-v0.7.0-alpha.zip](https://github.com/Phoebe-hhh/hand2stack/releases/download/v0.7.0-alpha/hand2stack-v0.7.0-alpha.zip)**

Do not upload GitHub's automatically generated **Source code** archives to Moodle. The correct package is named `hand2stack-v0.7.0-alpha.zip` and contains the plugin root folder `hand2stack/`.

## Features

- Write mathematics directly with Apple Pencil, touch, or a mouse.
- Pen, whole-stroke eraser, undo, clear, and resizable writing area.
- Upload an existing handwritten image.
- Take a photo on a phone or tablet.
- Scan a Moodle-generated QR code to upload from another device.
- Review multiple recognized lines and select the intended answer.
- Edit the selected ASCII result, inspect its synchronized LaTeX form, and restore the original OCR value.
- Validate edited algebraic expressions with STACK's parser before insertion.
- Preserve complete multiline working automatically in STACK 4.13+ free-text inputs.
- Populate an optional hidden STACK textarea named `process` (or `processN`) with the recognized mathematical steps in order, excluding prose and generated summaries.
- Preserve prose and every recognized mathematics line during desktop and mobile free-text recognition.
- Show the uploaded source image beside the editable free-text transcription, with zoom and drag inspection.
- Select part of a recognized formula and insert only the confirmed STACK expression.
- Prevent stale recognition requests from replacing newer results and limit recognition requests per user.
- Recognize with Mathpix (the default), Claude, OpenAI, Google Gemini, DeepSeek, or any OpenAI-compatible service such as a local open model; the site sets the backend and a teacher can choose another for one quiz.
- Keep recognition credentials on the Moodle server rather than in browser JavaScript.
- Automatically remove expired mobile-upload sessions with a Moodle scheduled task.
- Optional research event logging (off by default) that records recognition, editing, validation, insertion, and submission events for consenting participants only, pseudonymised for a study or identified for everyday use.

## Requirements

- Moodle 4.4 or later.
- STACK question type installed and configured.
- PHP cURL, Fileinfo, and GD extensions.
- PHP intl extension (recommended): without it, full-width characters typed on a Japanese keyboard, such as `ｘ＝３`, are not folded to `x=3` when a learner edits a recognized answer.
- Moodle cron running every minute.
- Credentials for at least one recognition backend (for Mathpix, the default: App ID and App Key) and outbound HTTPS access to its API, such as `api.mathpix.com`.

## Installation

1. Download the prepared ZIP above.
2. In Moodle, open **Site administration → Plugins → Install plugins**.
3. Upload the ZIP and complete the validation and installation steps.
4. Visit **Site administration → Notifications** if Moodle requests a database upgrade.
5. Open **Site administration → Plugins → Local plugins → Hand2STACK**.
6. Enable the plugin, choose the **Recognition backend** (Mathpix by default) and enter its credentials.
7. Leave **Mobile public base URL** empty for normal installations.
8. Purge Moodle caches.
9. Open a STACK question preview or quiz attempt and test handwriting, recognition, and answer insertion.

Moodle installations in a subdirectory are supported automatically. For example, a site at `https://stack.example.edu/projects` generates plugin and mobile-upload URLs below that same `/projects` path. **Mobile public base URL** is only an override for unusual reverse-proxy or split-network configurations.

For a manual installation, extract the package as:

```text
moodle/local/hand2stack
```

Then visit **Site administration → Notifications**. When upgrading manually, back up and replace the existing plugin folder; do not copy `node_modules` to the server.

### Migrating from 0.2.x

Version 0.3.0 changes the Moodle component identity from `local_stackinputhelper` to `local_hand2stack`. It is not an in-place upgrade:

1. Disable the old Hand2STACK plugin but do not uninstall it yet.
2. Install `hand2stack-v0.3.0-alpha.zip` as a new plugin.
3. The new plugin copies the old Mathpix and operational settings during installation.
4. Enable and verify the new Hand2STACK plugin.
5. Uninstall and remove `local/stackinputhelper`.

Temporary mobile-upload sessions are intentionally not migrated.

## Student Workflow

1. Choose image upload, handwriting, or mobile upload beside a STACK answer field.
2. Submit the image or handwritten strokes for recognition.
3. For an algebraic input, select the relevant line or symbols; for a free-text input, compare the source image with the complete editable transcription.
4. Correct the selected recognized ASCII expression or free-text working if necessary. Free-text edits stay synchronized with the hidden STACK answer field.
5. Insert the confirmed algebraic expression.

The plugin does not submit the quiz answer automatically.

## Privacy

Uploaded images and handwriting are sent for recognition to the backend the site or the quiz uses: Mathpix by default, or Anthropic, OpenAI, Google, DeepSeek or the service an administrator configures. Each backend processes learners' images on its own servers under its own terms; check them against your institution's policies and any ethics approval before a study. Uploaded image files are not permanently stored by this plugin. Temporary mobile-upload sessions expire and are removed by a scheduled task. Administrators should confirm that external recognition complies with institutional policies.

Research event logging is disabled by default. When an administrator enables it and sets a study ID, it records interaction events only for users who hold the `local/hand2stack:researchparticipant` capability in the quiz context; no role has this capability by default and site administrators are not included automatically. Events are stored with a pseudonymous participant ID; only a quiz whose log identity is set to Identified (everyday use) also stores the Moodle user ID. They never include images or handwriting coordinates, and are covered by Moodle's privacy export and deletion requests. Enable it only under an approved study protocol.

## Repository Layout

- [`hand2stack/`](hand2stack/) — the Moodle plugin source and detailed documentation.
- [`.github/workflows/release.yml`](.github/workflows/release.yml) — tests, builds, and publishes tagged releases.
- [`scripts/build-release.sh`](scripts/build-release.sh) — creates the correctly structured Moodle installation ZIP for GitHub Actions.

The `scripts/` directory is release infrastructure, not an additional server component. Moodle administrators only need the ZIP from the release page.

## Development

```bash
cd hand2stack
npm ci
npm test
npm run build
```

See the [plugin README](hand2stack/README.md) for development details, configuration notes, and the release process.

## Status

Version `0.7.0-alpha` is intended for controlled pilot testing. New in 0.7.0, recognition goes through a backend chosen in the plugin settings: Mathpix stays the default, and Claude, OpenAI, Google Gemini, DeepSeek and any OpenAI-compatible service (including a local open model) can be used instead, site-wide or for one quiz. The LLM backends transcribe without correcting or solving and return Mathpix's format, so review, Free-text working and STACK conversion work as before. While a request runs, the learner sees its stage, a timer and a **Cancel** button, and a request that gets no answer stops with a timeout. The research log names the backend behind each recognition. In 0.6.3, the research log keeps a question's trace open through **Finish attempt…** until the real submission, ends each trace exactly once under a lock, logs interactive mode's **Try again** on its own, and links revisions and recognition edits to the Check and the Mathpix result they answer. The research export shows each event's Moodle step and the raw fraction of every Check, and deleting a quiz attempt also deletes its research events. Recognition is refused for quizzes whose input mode is Record only or Off. Version 0.6.2 added Mathpix's original AsciiMath in the Algebraic ASCII tab with background STACK validation, AsciiMath Free-text working, complete multiline operator conversion and the iPad image fix. `cli/check_research_log.php` reports gaps, failed deliveries and split traces before analysis. Run the Moodle upgrade after installing it, and do not purge caches or upgrade while a study is running. The automated suite, now also run by CI on every push with Moodle PHPUnit on 4.4 and 4.5, covers algebraic candidate selection and editing, free-text document preservation, process-data synchronization, guarded sibling-answer matching, STACK-validated insertion, research event logging and its privacy provider, responsive handwriting geometry, request ordering, rate limiting, mobile behavior, endpoint safety, and session cleanup.

## License

Hand2STACK is licensed under the GNU General Public License v3 or later, the same license as Moodle and STACK. See [COPYING.txt](COPYING.txt).
