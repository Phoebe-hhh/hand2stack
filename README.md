# Hand2STACK

**Handwriting and photo input for STACK in Moodle**

Hand2STACK lets learners write mathematics directly on screen, upload a photo,
or send a photo from a phone via QR code. Learners review and edit the
transcription before inserting an algebraic answer or using their full working
in a STACK free-text input.

[Download v0.7.0-alpha for Moodle](https://github.com/Phoebe-hhh/hand2stack/releases/download/v0.7.0-alpha/hand2stack-v0.7.0-alpha.zip) · [Release notes](https://github.com/Phoebe-hhh/hand2stack/releases/tag/v0.7.0-alpha)

## How it works

```mermaid
flowchart TD
    A["Write on screen, upload an image, or send a phone photo"]
    A --> B["Recognize handwritten mathematics"]
    B --> C{"STACK input type"}
    C -->|Algebraic| D["Select and edit the expression"]
    D --> E["Validate and insert into STACK"]
    C -->|Free-text| F["Compare the image with the editable transcription"]
    F --> G["Keep prose and intermediate steps in STACK"]
```

Learners use STACK's own controls to check or submit their answers.

## Worked examples

### Algebraic input

Select a recognized expression, edit it, and preview its STACK syntax.

<img src="docs/images/algebraic-original.png" width="280" alt="Handwritten solution to a logarithmic equation, including the domain restriction x greater than 2">

![Algebraic review panel showing recognized lines, the editable ASCII expression, and the STACK conversion of the selected intermediate equation](docs/images/algebraic-review.png)

### Free-text input

Compare handwritten working with the editable transcription and rendered preview.

![Free-text review showing a handwritten definite integral, its editable transcription, and the rendered working with final answer 2](docs/images/free-text-review.png)

## Features

- **Handwriting and photos.** Write with a stylus, touch, or mouse using an eraser,
  undo, and a resizable canvas. Upload an existing image or scan a QR code to send
  a photo from another device.
- **Algebraic answers.** Select a recognized line or part of a formula, edit its
  ASCII form, preview the LaTeX, and validate edits with STACK's parser before insertion.
- **Free-text working.** With STACK 4.13 or later, keep prose and multiple lines
  of working in an editable transcription alongside the source image. An optional
  hidden `process` or `processN` field can store the recognized mathematical steps.
- **Configurable recognition.** Mathpix is the default. Administrators can also
  configure Claude, OpenAI, Google Gemini, DeepSeek, or an OpenAI-compatible
  service, including a locally hosted model. Teachers can select a configured
  backend for an individual quiz when site settings allow it.
- **Optional research logging.** Record recognition, editing, validation,
  insertion, and submission events for authorized participants. Logging is disabled
  by default.

## Download

For Moodle installation, use the prepared `hand2stack-v0.7.0-alpha.zip` release
asset linked above. It contains the required `hand2stack/` plugin folder.
GitHub's automatically generated source archives package the entire repository.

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

## Privacy

Uploaded images and handwriting are sent for recognition to the backend the site or the quiz uses: Mathpix by default, or Anthropic, OpenAI, Google, DeepSeek or the service an administrator configures. Each backend processes learners' images in its configured environment under the applicable terms; check them against your institution's policies and any ethics approval before a study. Uploaded image files are not permanently stored by this plugin. Temporary mobile-upload sessions expire and are removed by a scheduled task. Administrators should confirm that external recognition complies with institutional policies.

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

## Project status

Version 0.7.0-alpha is intended for controlled pilot testing. It adds configurable
recognition backends, quiz-level backend selection, and progress, cancellation,
and timeout feedback during recognition. See the [changelog](hand2stack/CHANGELOG.md)
for release details, research logging changes, and upgrade notes.

## License

Hand2STACK is licensed under the GNU General Public License v3 or later, the same license as Moodle and STACK. See [COPYING.txt](COPYING.txt).
