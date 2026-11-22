# Changelog

Hand2STACK was previously known as STACK Input Helper. Releases from 0.3.0 onward
use the Moodle component name `local_hand2stack` and install in `local/hand2stack`.

## Unreleased

- Recognition goes through a backend chosen in the plugin settings (**Recognition backend**), and a teacher can choose another for one quiz on its settings page, next to the input mode. The quiz's choice is locked once learners have attempted it, like the input mode. **Use this backend on every quiz** lets the administrator apply the site's backend everywhere; the quizzes' own choices are kept for when it is turned off. Mathpix is the default, so a site that never visits the settings behaves as before. The Mathpix code moved from `ocr\mathpix_client` to `ocr\provider\mathpix`.
- New recognition backend: **Claude (Anthropic)**, set up under its own heading in the plugin settings (API key, model, effort, timeout; default model `claude-opus-5-5` at medium effort). Claude is asked to transcribe without correcting, completing or solving anything, and answers in a fixed JSON schema with the text in Mathpix's format, so the review rows, Free-text working and STACK conversion are unchanged. Its AsciiMath serves only the Free-text working (see below); the review rows take the LaTeX path, which keeps ambiguous notation such as `p(x)` for the learner. Handwriting is drawn as a PNG on the server (PHP GD) and sent as an image. Requests use Moodle's HTTP client, as Mathpix's do, so the site proxy applies; a safety decline is retried on a fallback model by the API where the model supports it, and otherwise reported as an error. Privacy metadata names Anthropic as an external location.
- New recognition backend: **DeepSeek**, through its OpenAI-compatible Chat Completions API (API key, model, timeout; default model `deepseek-flash`, which accepts images). It receives the same transcription instructions as Claude, now shared in `ocr\transcription_prompt`; its JSON mode takes no schema, so the `{"text": ...}` shape is stated in the prompt and checked on the reply. A `content_filter` stop is reported as a refusal. Learners' images are processed on DeepSeek's servers, which the setting's description asks administrators to check against their ethics approval before a study.
- The plugin settings group recognition under one **Recognition** heading and show only the chosen backend's settings; the others keep their saved values. The upgrade writes the Claude and DeepSeek defaults (version 2026112002), so saving the page no longer stores an empty model or the first effort in the list.
- Claude and DeepSeek also list each formula in Mathpix-style AsciiMath (`x!=-1`, `(1)/(sqrt2)`, `{:[...],[...]:}`), which the Free-text working uses, as it uses Mathpix's: `x \neq -1` reads `x!=-1` rather than `not(x=-1)`, and `\pi` reads `pi` rather than `%pi`. Formulas are paired with the text's in order when the counts agree, and by LaTeX otherwise; one without a match keeps the LaTeX conversion. The algebraic review rows never use an LLM's AsciiMath: Mathpix's is trusted there (implicit products are made explicit on Insert), and an LLM's could differ from its own LaTeX.
- The Claude, DeepSeek and GD error messages reach the learner. Their codes were missing from the list of errors safe to show, so every failure read "The request could not be completed": a missing API key, a refused transcription and a failed request now say so, and the service errors answer HTTP 503 like Mathpix's. A test checks that every error code under `classes/ocr/` is on that list.
- A quiz's **Recognition backend** lists only the backends whose API key is set, so a teacher cannot pick one that fails every request. A quiz that chose a backend whose key was removed later keeps it in the list, marked as not configured.
- An LLM transcription with no formulas, such as "I could not solve it", stays prose. Its whole text was taken as the formula, so the recommended answer read `I*could*not*solve*it`. The first formula in the text, or else in the backend's list, now plays the part of Mathpix's `data` LaTeX.
- Claude and DeepSeek model IDs keep their dots (`deepseek-v3.2` was saved as `deepseek-v32`); a setting with other characters is refused rather than silently cleaned. Both backends report a missing PHP cURL extension as Mathpix does (`curlrequired`), and raise PHP's time limit to their timeout so a slow answer is not cut off where waiting counts. The timeout and rate-limit descriptions say that a proxy may give up first, and that the per-user limit counts every backend together.
- A mobile upload uses the backend of the quiz its QR code was opened from, saved with the session.
- Research log: `recognition_completed` names the backend that produced the result (`recognizer`). A quiz that follows the site default changes backend if the administrator changes the setting, so check this field before comparing results across a study.
- A thin space between two numbers (`2\,3`, `1\,000`) is no longer removed before the check that keeps "2 3" as written, so it is not converted to `23` or `1000`, which STACK would accept as a different number. Where it only separates (`f(x)\,dx`, `2\,x`) the result is unchanged.
- A system of equations written with `cases` and aligned at its relations (`\begin{cases}x+y &= 3\\ x-y &= 1\end{cases}`) converts to the list `[x+y=3,x-y=1]`, as the same system written `\left\{\begin{array}` does. It came out as `\begin(cases)*x+y&=3…`.
- Edited ASCII `cot^(-1)(x)`, `sec^(-1)(x)` and `csc^(-1)(x)` are the inverse functions (`acot(x)`…), as `\cot^{-1} x` already was; they became `cot(x)^(-1)`.
- Mathpix's AsciiMath rows are paired with the LaTeX rows only when each pair has the same digits in the same order (an item number may be on one side), not merely when both sides have as many rows. Rows split differently could take a neighbour's AsciiMath, which Insert trusts.
- A mobile upload stores its review rows (new column `lines` on `local_hand2stack_sess`; version 2026112100 on main, 2026112101 on this branch, whose upgrade also adds the backend columns for a site that took main's 2026112100 first), and the page polling for it receives them. They were recomputed without Mathpix's AsciiMath, so the same photo could insert a different value by phone than by direct upload.
- Converted for STACK shows nothing, with "Converting and validating…" or "Conversion failed", until the server has validated a row whose AsciiMath Insert validates (Mathpix's AsciiMath, or an edit). It showed the LaTeX-derived value meanwhile, after Restore original and after an edit typed back to the original, while Insert inserted the validated one. Restoring a row validates it again, and the pause preview and Insert share one request instead of sending the same AsciiMath twice.
- When Moodle cannot return the interface strings together, they are loaded one by one, so a single missing string keeps its English default instead of all of them; an error while starting is logged to the console.
- Removed code that had no effect: `algebra::variable_products` (each branch returned the word unchanged) with `patterns::IDENTIFIERS`, six patterns in `tidy` that no input reaches any longer, the duplicated AsciiMath row splitting and pair lookup in `freetext_builder` (it uses `asciimath::rows` and `document_builder::matching_ascii`), and the unused strings `nofieldfound`, `asciiunavailable`, `approximation`, `freetextpreview` and `partialselectionfailed`.
- A Mathpix error given as an object reaches the server log as JSON text rather than an array.
- The server log of a failed request includes the service's own reason (the exception's debug info), such as DeepSeek's "Insufficient Balance" or Mathpix's error message. It held only the generic message, such as "The DeepSeek request failed."

## 0.6.3-alpha - 2026-11-20

- Research log: **Finish attempt…** no longer ends a question's trace. It only opens the quiz summary page, from which a learner can return and go on working; the trace was ended at the click (`task_finished`, `quiz_finish_triggered`), so work after returning counted no active time, was marked `revisit`, and the real submission added no `task_finished`. The click is still a `submit_triggered` with `submitterKind: "finish"`. A learner who returns gets one `submit_confirmed` with `returnedToAttempt: true` and no `feedback_observed`, so the next edit is not a `revision_started`. The task ends on the review page after the real submission (`quiz_finished`) or, failing that, by the server five minutes after it. `quiz_finish_triggered` is no longer written; earlier logs keep it.
- Research log: a browser's `task_finished` that arrives after the server has ended the trace replaces the server's event and keeps its `reason` and `moodleState` as `serverFinish`. It was acknowledged as a duplicate and dropped, with its `activeTimeMs` and final answers.
- Research log: an event whose payload claims `"source": "server"` is rejected; only the server's own `task_finished` carries it. The export looks for it only among `task_finished` events rather than in every payload of the study.
- Research log: a send batch for a closing page is measured in UTF-8 bytes. It was measured in characters, so Japanese answers could exceed a beacon's 64 KiB and wait for the next page.
- Research log: when the server answers that logging is off, the page stops sending but keeps its unsent events in the browser. It deleted them, so turning the setting off for a moment lost what open pages had not sent yet. They are sent once logging is on again, or expire as before.
- Research log: a question preview asks for the participant capability in the user's own context, as `event.php` does. A role assigned only in a course made the preview log events that the server then rejected.
- Research export: the download raises PHP's time and memory limits (each Check is graded again, which for STACK asks Maxima), and the page recommends CSV or JSON, as a spreadsheet cell holds at most 32,767 characters.
- Interface strings reach the browser through Moodle's string API (`strings_for_js`, read with `core/str`) and endpoint URLs come from `M.cfg.wwwroot`. Both were arguments of `js_call_amd`, far beyond the 1024 characters at which Moodle warns in developer debugging.
- A quiz page without STACK answers is left alone: it is no longer widened to 1200px, and no "No visible STACK input found" warning is logged.
- Recognition requests name the page they come from, and are refused for a quiz whose input mode is Record only or Off. A request made by hand can omit the page, so the per-user rate limit remains what bounds recognition.
- Privacy metadata also lists the event's `eventid`, `qbankentryid`, `questionversion`, `pluginversion` and `schemaversion`.
- CI also runs `moodle-plugin-ci validate` and `savepoints`.
- Research log check: an answer that STACK itself fills from the working (`answer_inserted` with `"via": "stack_js"`) is no longer reported as an action without modality. It has none by design, so every question with an `[[extractor]]` was flagged.
- Research log: interactive mode's **Try again** (`q<usage>:<slot>_-tryagain`) is logged as `submitterKind: "tryagain"` for its own question only. It was logged as `other`, with a `submit_triggered` for every question on the page. Try again does not grade, so it awaits no `feedback_observed` and keeps the earlier feedback for the revision that follows.
- Research log: `revision_started` names the feedback it answers (`feedbackEventId`) and the Check that produced it (`submissionEventId`), so a revision after several Checks is linked to the right one without inferring it from event order.
- Research log: `feedback_observed` and `revision_started` record `tryAgainShown`. In interactive mode a wrong Check that leaves tries keeps the question in Moodle's `notyetanswered` state, so `state` alone could not tell it from an unanswered question; the Try again button the page then shows can.
- Research log: events that come from a recognition result (line and Free-text edits, line and partial selections, inserts and anchored fills) carry `recognitionEventId`, the `eventid` of its `recognition_completed`. It is saved with the result, so the panel restored after a Check still names the Mathpix output its edits came from.
- Research export: every row also shows the question's Moodle step at the time of the event (`stepseq`, `stepstate`, `steptriesleft`) and `steprawfraction`, the raw fraction of the latest Check up to then. Interactive mode stores no fraction for a Check that leaves tries (its step is `todo`), so the export grades that Check's saved response again, without the behaviour's penalty: a two-part answer now reads `0 → 0.5 → 1` round by round, where only the final `1` was available. The existing columns are unchanged. An event is dated by its browser time on the server clock, using each trace's smallest `servertime - clienttime`: `servertime` is stamped once per batch, so an edit that arrived with a later batch would otherwise show a later round. A `submit_triggered` shows the round before the step it causes.
- Research log: deleting a quiz attempt also deletes its research events. Without the attempt there is no mark, step or saved response to read them with, a quiz export cannot place them, and a privacy request cannot find whose they are. Moodle does not notify plugins when it removes previews or deletes a course, so the hourly cleanup task also deletes the events of any question usage that no longer exists. Deleted events cannot be recovered: export the study before deleting attempts or resetting a course.
- Research log: a trace can no longer end twice. The browser's `task_finished` and the server's (added after an attempt is finished) each checked for an existing one and then inserted, so two requests at the same moment could both pass the check. Both now hold the same Moodle lock for the question while they check and insert. A browser event that cannot get the lock within five seconds is neither acknowledged nor rejected, so the page sends it again; the server task fails and Moodle retries it.
- CI runs on every push to main and every pull request, not only on release tags: the JavaScript tests and AMD build check, and the plugin's PHPUnit tests on Moodle 4.4 (PHP 8.1) and 4.5 (PHP 8.3) through `moodle-plugin-ci`. A release tag is published only after the same checks pass.
- The repository carries the GPLv3 text as `COPYING.txt`, the same file STACK uses, so GitHub shows the license; every PHP file has the GPL header and `package.json` declares `GPL-3.0-or-later`.

## 0.6.2-alpha - 2026-10-30

- Show Mathpix's original AsciiMath in an Algebraic input's ASCII tab, while keeping the LaTeX tab unchanged. On Insert, normalize and validate the current ASCII as STACK before writing it to the answer. The plugin version is advanced so Moodle refreshes the class map for the new AsciiMath row parser during an update.
- Make AsciiMath's implicit multiplication explicit before inserting it into a STACK answer. Mathpix's `(2x(x+4)-(x^(2)+1))/(x+4)` previously became `(2*x(x+4)-(x^2+1))/(x+4)`, which strict STACK rejected for a missing star; it now becomes `(2*x*(x+4)-(x^2+1))/(x+4)`. This ASCII-only rule keeps ordinary `f(x)`, `g(x)` and `h(x)` calls, while the conservative LaTeX review path remains unchanged.
- Read Mathpix's parenthesised AsciiMath logarithm base, such as `log_(2)(x-1)(x-3)`. It previously stayed as invalid `log_(2)*(x-1)*(x-3)` after an edit; it now becomes `(log(x-1)/log(2))*(x-3)`. An explicitly grouped product, `log_(2)((x-1)(x-3))`, keeps the whole product inside the logarithm.
- Validate untouched Mathpix AsciiMath in the background when the review panel opens, so the **Converted for STACK** preview is the value Insert will use. An Insert immediately after recognition now reuses the same in-flight validation.
- Keep the source of each review row's ASCII explicit. A row whose ASCII is a LaTeX-derived STACK fallback no longer goes through the AsciiMath-only implicit-product rule on Insert, so ambiguous notation such as `p(x)` remains for the learner to decide.
- Pair Mathpix AsciiMath rows with LaTeX rows only when both representations contain the same number of rows. If their line splitting differs, every row keeps its LaTeX-derived STACK fallback instead of silently receiving another row's ASCII.
- Publish alpha tags as GitHub pre-releases rather than marking them as the latest stable release.
- Convert every integral in a sum or difference of integrals. `\int_{0}^{2} x^{2} d x-\int_{0}^{2} x d x+\frac{2}{3}`, as Mathpix returned a handwritten line, was left as `\int[0]^2*x^2*d*x-\int[0]^2*x*d*x+2/3`: an integral ran on to the next relation or closing bracket, so the terms after its differential made it unrecognisable. Each integral now ends at its own differential when a `+` or `-` follows it, giving `int(x^2,x,0,2)-int(x,x,0,2)+2/3`.
- Convert every limit, sum, product and `\frac{d}{dx}` derivative in a row, not only the first: `\lim_{x\to 0} x=\lim_{y\to 0} y` left the second as `\lim[y->0]*y` and is now `limit(x,x,0)=limit(y,y,0)`, and `\lim_{x\to 0}(x^2+2x)+\sum_{i=0}^{\infty}(i^2+2i+1)` converts both operators.
- End a limit, sum, product or derivative at the bracket or argument list around it: `\int_0^1 \sum_{k=1}^{n} x^k dx` gave `int(sum(x^k,x,0,1),k,1,n)` and is now `int(sum(x^k,k,1,n),x,0,1)`. An integral also ends at its differential before a product or quotient: `\int_0^1 x dx \cdot \int_0^1 y dy` is `int(x,x,0,1)*int(y,y,0,1)`.
- A sum or product over `i` makes `i` an index throughout the expression, as a subscript `i` already did: `\sum_{i=1}^{n} \sum_{j=1}^{m} i j` is `sum(sum(i*j,j,1,m),i,1,n)`, where the outer index used to become `%i`.
- Read Mathpix's spaced differential `\mathrm{~d} x` as `dx`. Only `\mathrm{d}` was recognised, so `\int x \mathrm{~d} x` converted to nothing and `\int_0^1 x \mathrm{~d} x` to `1*x*x`.
- Integrate 1 when only the differential follows the integral sign: `\int_0^1 dx` gave `int(,x,0,1)`, which STACK rejects, and now gives `int(1,x,0,1)`.
- Read an unbraced upper limit as one token, as LaTeX does: `\int_0^1x dx` is `int(x,x,0,1)`, not an integral up to `1*x`.
- Free-text working keeps a row's leading `=` as written. A handwritten integral worked out row by row lost the `=` that continued each row (`= \int_0^2 x^2 dx - …` gave `` `int(x^2,x,0,2)-…` ``); it now stays `` `=int(x^2,x,0,2)-…` ``, as `f'(x)` already did. A review row still inserts the value alone: `= 2` inserts `2`.
- Leave as written what has more than one reading, so that the learner, not the converter, decides it and STACK rejects it visibly until then:
  - a limit, sum, product or `\frac{d}{dx}` body without brackets that a `+` or `-` follows: `\lim_{x\to 0} x^2+2x` may be `limit(x^2+2x,x,0)` or `limit(x^2,x,0)+2*x`, and used to give the second. A body in brackets, or one that a relation or the end of the row closes, still converts;
  - a letter before brackets: `F(2)`, `p(x)` and `a(x+1)` stay as written for the question's insert-stars setting, as run-together names such as `xy` already did, instead of `F*(2)`, `p*(x)`, `a*(x+1)` (only `f`, `g` and `h` were read as functions). `ax` is no longer split into `a*x` while `xy` stays whole. A number or a closing bracket before brackets is still a product: `2(x+1)(x-1)` is `2*(x+1)*(x-1)`;
  - a space before a number, which would join the two: `2 3` gave `23`, `\frac{1}{2} 3` gave `1/23` and `x 2` the name `x2`;
  - `\log^{-1} x`, `\ln^{-1} x` and `f^{-1}(x)`, which may be an inverse or a reciprocal. `^{-1}` on every trigonometric and hyperbolic function is the inverse function by convention: `\sinh^{-1} x` is `asinh(x)` and `\sec^{-1} x` is `asec(x)`, where they gave `sinh(x)^(-1)` and `sec(x)^(-1)`;
  - `\pi_{i=1}^{n}`, which was read as a product sign Mathpix had misread;
  - absolute value bars that pair more than one way (`|a|b|c|` gave `abs(a)*b*abs(c)`) and norms (`||x||` gave `abs()*x*abs()`);
  - a factor or term around a `cases` block, which was dropped: `2\begin{cases}…\end{cases}` lost the `2` and `…\end{cases}+1` the `+1`;
  - a `\left\{` array whose columns are not aligned at a relation.
- Convert an inverse trigonometric function whose bracketed argument holds brackets of its own: `\tan^{-1}(x^{2})` is `atan(x^2)`, where it stayed as written.
- Convert `e^{-1}(x+1)` and `x^{-1}(x+1)`, a reciprocal times a bracket: only `f^{-1}(x)`, where the letter is not in the bracket, may be an inverse function and stays as written.
- Convert an integral with its differential on the fraction line: `\int_{0}^{1} \frac{dx}{1+x^{2}}` gave `\int[0]^1*(d*x)/(1+x^2)` and is now `int((1)/(1+x^2),x,0,1)`.
- Convert a `cases` block in round brackets, `f(x)=\left(\begin{cases}…\end{cases}\right)`, as its if/elseif form.
- Keep the whole formula of a row after its prose. `\text{area } \frac{1}{2}\cdot 3\cdot 4=6` gave `1/2`, the first fraction, and other rows their longest equation; it is now `1/2*3*4=6`.
- Read a system aligned at its relations as a list of equations: `\left\{\begin{array}{rl}x+y&=3\\x-y&=1\end{array}\right.` gave `matrix([x+y,=3],[x-y,=1])` and is now `[x+y=3,x-y=1]`.
- Read an unbraced fraction or root in an exponent as the exponent: `2^\frac{1}{2}` gave `2^1/2`, which is 1, and is now `2^(1/2)`.
- Keep a leading minus in a formula: `- 3x+2` lost its sign as if it were a list bullet. A row such as `3.x` is no longer read as item number 3.
- Drop `\big`, `\Bigl` and similar size commands: `\bigl|x\bigr|` gave `\bigl*abs(x\bigr)` and is now `abs(x)`.
- Free-text working writes each formula in the AsciiMath Mathpix returns for it, which STACK's `[[ascii]]` preview displays as the learner wrote it, instead of converting it to STACK syntax. A definite integral showed as `∫((x²−x+2/3),x,0,2)`, `x≠−1` as `not(x=-1)` and `π` as `%pi`; they now show as written, and nothing has to be decided about what an unbracketed limit or sum covers. A displayed formula is an `[[ascii]]` block, a backtick alone on the lines before and after it with one row per line, so its rows are shown one under another and aligned at their relations instead of running into one line. Inline maths stays in backticks within the prose. A formula Mathpix gives no AsciiMath for is converted as before. A row that opens with prose, which Mathpix sometimes keeps inside a handwritten block (`"Answer: "4`), is written outside the block as `Answer: `4``, so STACK's `[[extractor]]` still finds the labelled line, and Mathpix's `f^(')(x)` is written `f'(x)`, which shows the same and matches a label such as `f'(x) =`.
- Keep an uploaded image under a Free-text answer on iPad. The image saved for the answer was made only after recognition came back, by drawing it from an `<img>`, and on iPad Safari it was sometimes blank after Check, so the Original work beside a wrong answer showed an empty frame. It is now shrunk from the file itself (`createImageBitmap`, upright as the photo's orientation says) as soon as the image is chosen for a Free-text answer, while it is recognized, and dropped if the recognition fails.
- The Free-text working box no longer has a style of its own: it uses the page's textarea font and line height, like STACK's own Free-text box, instead of a 16px font with 1.65 line spacing.

## 0.6.1-alpha - 2026-10-22

- Research traces now end when a quiz attempt is finished. Moodle's question navigation and **Finish attempt …** link submit the quiz by clicking Next with its name cleared, so these submits were logged as `submitterKind: other`, and the last page's Next as `next`: finishing a quiz never logged `task_finished`, which was only recorded for a question graded correct. They are now `finish` when they go to the summary page and the new `navigate` otherwise. Questions on other pages, a closed tab or an attempt submitted when time ran out are covered by the server: five minutes after an attempt is submitted or abandoned, it adds a `task_finished` with `"source": "server"`, `reason` `server_attempt_submitted` or `server_attempt_abandoned` and Moodle's final question state to the latest trace of each question that has events but none; a browser's `task_finished` arriving later is acknowledged and not stored twice. `task_finished` also carries the `submissionEventId` of its submit, which was always null. Run the Moodle upgrade after updating.
- Log a value STACK writes into an answer field itself, such as an `[[extractor]]` filling the final answer from the working's last `Answer = …` line, as `answer_inserted` with `via: stack_js`. These writes were taken for Hand2STACK's own and not logged, so the step from working to final answer was missing.
- Add a **Log identity** setting to each quiz, beside the input mode, so the research log can show who made each event in everyday use. **Pseudonymised (study)**, the default, keeps the log as before: learners appear only as `anonuserid`. **Identified (everyday use)** also stores the Moodle user id with each event, and the downloaded log fills the new columns `identified`, `userid`, `username`, `idnumber` and `fullname`; for pseudonymised events they stay empty. Question previews are never identified, and like the input mode the setting is locked once students have attempted the quiz. The event table gets `userid` and `identified` columns; existing events stay pseudonymised and are not linked back to their users. The privacy API now finds a user's events by user id as well as by pseudonym. Run the Moodle upgrade after updating.
- Record the input method of a part of a formula selected on a panel restored after a Check. The `candidate_selected` event with `kind: partial` logged `modality: null` there, as the restored panel has no recognition of its own; it now falls back to the method saved with the result, as the panel's other events already did.
- Keep both statements of a review row whose prose sits inside the formula. `x>0 \text{ so } x>2`, as Mathpix often returns a handwritten line, was converted to `x>0*x`, dropping `x>2` without a STACK error; it is now `x>0,x>2`, as when the prose lies outside the formula. Only `or`, `and` and their Japanese forms were handled before.
- Leave a `cases` block unconverted when a branch without a condition comes before another branch. `\begin{cases} 1 \\ 2 & x>0\end{cases}` became `1 elseif x>0 then 2`; there is no `if`/`elseif` form in the order written, and moving the branch would rewrite the answer, so STACK now rejects the block as OCR returned it. A last branch without a condition is still the `else`.
- Record `pageActive: false` on the first `interaction_started` of a quiz page opened in a background tab. The page paused only after its first events, so they still claimed to be worked on; the active time was already right.

## 0.6.0-alpha - 2026-10-20

- Record each question's active time, one question at a time. The research log gets two new events, `activity_paused` and `activity_resumed`. A question alone on its page is timed from the start; on a page with several, the one the learner focuses, points at, types in or uses Hand2STACK on becomes the current one, and switching logs `question_switch` for both. Only the current question pauses when the page is hidden, the window loses focus or the learner leaves, and resumes when they come back; a file or camera picker, or STACK's preview frame, does not count as leaving. `submit_triggered` and `task_finished` carry `activeTimeMs`, the question's time so far across reloads, so time on other questions or other tabs is no longer part of a task's duration. A finished question's clock does not run again; `interaction_started` marks such a visit with `revisit: true`.
- Keep each question's research trace when sessionStorage is lost. Moodle clears the whole sessionStorage when its JavaScript revision changes (a cache purge or a plugin upgrade), and a new tab starts without it; a question in progress then began a new trace, with its sequence and active time back at zero. A copy of each trace is now kept in the browser's IndexedDB, and the page reads it back (waiting at most a second) before it logs, so the question goes on with the same trace; `interaction_started` says `traceFrom: "indexeddb"`.
- Research events the server will not have are no longer dropped. An event it rejects, does not name in five answers, or that cannot be sent within 7 days stays in the browser as a dead letter (`rejected`, `unresolved` or `expired`), and a `delivery_failed` event, without the learner's data, tells the server which event of which trace it was. A dead letter is removed 30 days after the server has stored its `delivery_failed`, and kept until then, for at most 180 days. Pending events keep their attempts and last error.
- An edit still being typed is kept in the browser's IndexedDB, under the learner and study as well as the question, and in localStorage when the tab is hidden, and is removed only after its `edit_committed` is stored, so an edit interrupted by a closed tab or a crash is logged the next time the question is opened, as `trigger: "recovered"`. Each edit carries a `burstId`. Edits also record `beforeLength`, `afterLength` and `truncated`, and every answer snapshot lists clipped inputs in `truncatedAnswers`, so a clipped record is never taken as complete.
- After a Check, actions in the restored review panel (choosing a line, inserting, editing a line) are logged with the input method the result came from; they had no `modality`.
- Add `cli/check_research_log.php`, which reports per question trace any gaps in the event sequence, failed deliveries, edits logged twice, clipped or unlabelled events and unfinished tasks, with each task's active and wall-clock time.
- Research events are no longer lost when the network drops, the page reloads or the tab closes before they are sent. Each event is kept in the browser's IndexedDB until `event.php` confirms it by id (the response now lists `acknowledgedIds` and `rejectedIds`), and the next quiz page, the tab becoming visible again or the browser coming back online sends what is left under the same event id, which the server stores once. Failed sends are retried with a growing wait; a beacon on leaving the page no longer counts as delivered. An edit still being typed is committed when the tab is hidden, too. The local copy is kept per study and participant, and cleared when the server turns logging off. Purge Moodle caches after updating.
- After a Check or a reload, the blue text in an edited Free-text box (and a review row's ASCII box) now shows only the characters the learner changed. Two separate edits used to turn everything between them blue, as the restored box was compared with the recognized text as one changed span; it is now compared character by character.
- Keep the handwriting on each answer's canvas until the quiz is finished. After a Check, Next or Save the page reloaded with only the recognized result, so changing one part meant writing the whole answer again; the strokes now come back on the canvas, which opens again, ready to erase or add to. Like the saved result, they stay in the browser tab's `sessionStorage` and belong to that attempt only; **Clear** forgets them.
- On iPad, the Original work image of a Free-text answer came back blank after a Check when it was the first recognition on the page. The saved copy of handwriting is now taken straight from the canvas, and an uploaded photo is decoded before it is copied.
- Complete the research trace around a question: record one `task_started` event with every initial answer field, a `submit_confirmed` event when Moodle returns the submitted page, STACK's rendered PRT feedback items, and one `task_finished` event after a completed grade or final quiz submission. Confirmation, feedback and completion carry the original `submit_triggered` event ID, so feedback-led revisions can be assigned to the correct submission.
- Add a research log download. Teachers open it from a quiz's **More** menu (**Hand2STACK log**) and get that quiz's events; site administrators can download a whole study, or one course, from the Local plugins section of Site administration. Formats are those of Moodle's download selector (CSV, Excel, JSON, ODS). Each row also carries the course, quiz, study condition, question name and the question's final state and mark. Usage ids are replaced by an HMAC pseudonym `anonattemptid`, and no names or user ids are exported. In CSV, Excel and ODS files, text starting with `=`, `+`, `-` or `@` (a course, quiz or question name, or an answer) is prefixed with `'` so a spreadsheet never runs it as a formula; JSON and HTML keep the text as written. New capability `local/hand2stack:exportlogs`, given to editing teachers and managers. Run the Moodle upgrade after updating.
- Add an **Input mode** to each quiz's settings page, for a study's keyboard condition. **Record only, no buttons** hides every Hand2STACK control, so the quiz looks like plain STACK, but participants' typing, validation, submission and feedback are still recorded. **Off** behaves as if the plugin were not installed. **Normal** stays the default. Each research event now has a `studycondition` column, `keyboard` or `hand2stack`, written by the server from the quiz when the event arrives; question previews leave it empty. The mode is locked once students have attempted the quiz. Run the Moodle upgrade after updating.
- Show the original image under a locked Free-text answer below STACK's side-by-side free-text container, not inside it, where it became a squeezed column between the box and the `[[ascii]]` preview. The widened container also keeps its padding inside its width.
- While auto-fill is paused, no longer parse the working after each edit or recognition to match inputs that will not be filled.
- `npm run check` now runs the tests, rebuilds `amd/build/` and fails if it differs, like the release workflow; the README's Development section lists where the reorganised code is.
- In Free text, put two formulas written on consecutive rows on consecutive lines. `\(x=1\)` and `\(y=2\)` on two rows were separated by a blank line; a blank line the learner wrote between them is still kept.
- Shift-click on a formula in the review panel now extends the selection from the symbol chosen before, as intended; it selected only the clicked symbol.
- Typing in a review row's ASCII box right after choosing part of its formula no longer lets the late conversion of that part overwrite the Converted for STACK box or raise an error in the browser console.
- Warn about a mobile upload address on the IPv6 loopback `[::1]`, as for `localhost` and `127.0.0.1`; the check compared the host without its brackets and never matched.
- Pause filling a Free-text question's other inputs from the working. Inputs with syntax hints such as `f(2)=` were filled from the matching line of the recognized working, but on handwriting the match was unreliable: a numbered row, prose before the label or `f'(x)` left a box empty or filled it with the wrong value. Those inputs now have their own Upload, Handwrite and Mobile buttons, like any other input. The code is kept, switched off by `autofill` in `amd/src/config.js`, and may return with a per-question setting.
- Reorganise the code without changing what it does. The server side is split by task: `classes/converter/` turns LaTeX into STACK syntax, one rule class per kind of notation; `classes/ocr/` calls Mathpix; `classes/layout/` builds the review rows and the Free-text working. The browser code is 25 AMD modules under `amd/src/` (`core/`, `ui/`, `modes/lines/`, `modes/freetext/`) instead of one 4200-line `main.js`; `npm run build` minifies each to `amd/build/`. Purge Moodle caches after updating.
- When a free-text box sits beside an `[[ascii]]` preview in STACK's side-by-side container, put the Upload, Handwrite and Mobile buttons, the handwriting canvas and the review panel above the pair. Inside the container they were stretched into a tall, empty middle column between the box and the preview; placed after it, STACK's rendering came above the handwriting. The page now reads handwriting, recognition, then rendering, and once the box is hidden the preview spans the question as wide as the review panel instead of shrinking to a narrow column. The README now recommends laying out a Free-text question without that container.
- In Free text, keep a prime derivative as written: `f'(x)` became `diff(f(x),x)` while `f'(2)` on the next row stayed `f'(2)`; both now stay as written, `f'(x)` and `f'(2)`. Free-text working is read, not graded. A single answer box still converts `f'(x)` to `diff(f(x),x)` for STACK.

## 0.5.0-alpha - 2026-10-15

- Keep the letters of a name together after its backslash goes. `r\pi` became `r*p*%i` and `e^{i\pi}` became `%e^(%i*p*%i)`, which STACK accepts with a different value; they are now `r*%pi` and `%e^(%i*%pi)`. Likewise `\alpha\pi` is `alpha*%pi` and `n\infty` is `n*inf`.
- Read `-\infty` after a term as subtraction: `x-\infty` became `x*m*%i*n*f`; it is now `x-inf`. After an operator, a bracket or an arrow it is still `minf` (`\lim_{x\to-\infty}`).
- Convert `\det` before a matrix, `\det\begin{pmatrix}1&2\\3&4\end{pmatrix}`, to `determinant(matrix([1,2],[3,4]))` instead of `d*%e*tmatrix(...)`, and multiply a factor written next to a matrix: `2\begin{pmatrix}...` is `2*matrix(...)`, not `2matrix(...)`.
- Keep notation whose meaning has no single STACK form exactly as written, so STACK rejects it visibly instead of accepting another value: possible cross products when either operand is marked as a vector, mixed numbers, accents, percentages, standalone degree marks, approximation signs, bare primes, unknown continuous names, and parenthesised pairs. No variable, derivative variable, percentage convention, interval/list meaning or approximation is inferred.
- Keep an unambiguous unit written after a number: `x=3\,\mathrm{cm}` became `x=3` in a review row and `x=3*c*m` elsewhere; it is now `x=3*cm`. Mathpix's `5 \mathrm{~cm}^{2}` is `5*cm^2`, `3 \mathrm{~km} / \mathrm{h}` is `3*km/h`, and adjacent `3 \mathrm{m} \mathrm{s}^{-1}` is `3*m*s^-1`, not `3*ms^-1`. Arbitrary upright words such as `\mathrm{or}`, `\mathrm{and}` and prose are not guessed to be units.
- Convert the Unicode `≠` like `\neq`.
- Insert exactly what the Converted for STACK box shows. A box whose Syntax hint was a label such as `x=` received `3` for a recognized `x=3`; it now receives `x=3`, as shown, and the learner decides what to insert.
- A formula part chosen by clicking or Shift-clicking is what Insert inserts, as a dragged part already was; Insert used to insert the whole row while the box showed the part.
- After an edit of a review row, show the server's conversion of the edit in the Converted for STACK box once the learner pauses, so the box shows the value Insert will insert.
- Write the hidden `process` input when the learner inserts an answer, not as soon as a recognition arrives, and update it with every later edit of that working. A recognition that is never inserted leaves it unchanged.
- The English fallback of the handwriting instructions no longer says to write with a finger.
- In Free text, never read a decimal as an item number: handwritten `1.5x=3` became `1. 1.5*x=3`; it is now `1.5*x=3`.
- Show a review row whose formula contains `\quad` once. The first row of a handwritten multi-row block (`x>2,50 \quad x=4`) was shown twice, as plain text and again as rendered maths.
- Write on the handwriting canvas only with Apple Pencil, a stylus or a mouse. A finger or a resting palm drew stray strokes; finger touches on the canvas are now ignored.
- Keep every formula of a review row, in order, instead of only the last one. `\(a<-2\), \(2<a\)` gave `2<a` and silently dropped `a<-2`; it now gives `a<-2,2<a`. `\(x>2\) なので \(x=4\)` gives `x>2,x=4`. An answer label such as `f(2)=` is still found at the start of any formula in the row.
- End the body of a limit, sum, product or `d/dx` at a `+` or `-` outside brackets, as `\sin x+1` already ends at `sin(x)+1`. `\lim_{x \to 0} \frac{\sin x}{x} + 1` became `limit(sin(x)/x+1,x,0)`, which STACK accepts with a different value; it is now `limit(sin(x)/x,x,0)+1`. A body in brackets, or one that starts with a sign, is kept whole.
- Lay out a piecewise function as it was written, a row per branch, instead of one `if ... then ... else` expression: each branch's value and condition are converted separately, words stay words, and the brace is kept as text on the first row. `f(x)=\begin{cases} x^2 & x>0 \\ 0 & \text{otherwise} \end{cases}` was cut at the word and became unreadable; in Free text it is now `f(x)=`, then `` { `x^2` `x>0` `` and `` `0` otherwise ``. No branch is assumed to be the `else`, and no condition is dropped. A handwritten page, which Mathpix returns as one array, no longer splits a piecewise function nested inside it into fragments of `\begin{array}`. A system of equations, with no conditions, is still one list `[x+y=3,x-y=1]`.
- In Free text, keep two statements written on one row with a gap (`x-2>0 \quad x>2`) on that row instead of breaking it.
- Leave every bare prime such as `x'`, `y'` and `y''` unconverted because it states no independent variable. An explicit `f''(t)` can still be converted by `t`.
- Remove only a prose label from an anchored answer. With the syntax hint `answer =`, `answer = x=3` gave `x`; it now gives `x=3`. A quantity label such as `f(2)=` still drops a restated value (`f(2)=3=3.0` gives `3`).
- Show the converted value in the line-by-line review, read-only, so the learner sees what Insert will put in the answer box.
- Multiply a number in scientific notation by the variable next to it: `2.5e-3 x` became `2.5e-3x`, which STACK rejects; it is now `2.5e-3*x`.
- Keep approximation notation exactly as OCR returned it. `x \approx 2.71` is not silently changed into the equality `x=2.71`, and a trailing decimal approximation is not discarded from an exact expression.
- Read `x_\text{max}` as the label of `x`, like `x_{\text{max}}`: it became `x_` and the prose `max`; it is now `x[max]`.
- Classify a row with `\neq` as a condition instead of an expression.
- In Free text, number only the rows that are kept (a `\\` followed by a newline lost `2.`), leave out the uploaded filename header, and keep the space before prose that follows a formula in the review row (` and then`, not `and then`).
- Report a Mathpix response that carries an error with status 200 as a failed recognition instead of an empty result.
- Show the remaining fixed interface text from the language pack (the "text" row status, the mobile QR tip and session status, and the localhost warning), and translate it into Japanese.
- Report malformed handwriting data as invalid strokes instead of a generic failure, and limit how often a user can create mobile upload sessions (counted apart from recognitions).
- Declare every stored field in the privacy metadata: the mobile session's ID, status and document text, and the research event's study, trace, page, order, slot, input, modality, question and times.
- After editing a review row that holds several formulas ("Since x>2, x=4"), update the formula the row's answer comes from, its last one, instead of the first.
- Remove unused code from the browser script (an old token selector and LaTeX parser) and four interface elements that were always hidden.
- Keep a decimal at the start of a row. `1.5x=3` lost `1.` as if it were an item number and became `5*x=3`; it is now `1.5*x=3`. Item numbers such as `1.` and `2)` are still removed.
- Translate the remaining Japanese strings (pen, eraser, the mobile URL setting, the request-failed message and the session cleanup task), and name the `local/hand2stack:use` capability and the rate-limit cache in both languages.
- Leave out the empty "Original work" heading in a Free-text panel that has no image, as after a mobile upload, which brings back only the recognized text.
- Convert a fraction or root whose numerator, denominator or radicand holds braces of its own. `\frac{x e^{-\frac{x}{2}}}{2}` (a fraction in an exponent inside a fraction) stayed `\frac(x*%e^(-x/2))*(2)`, which STACK rejects for the backslash; it is now `(x*%e^(-x/2))/(2)`.
- Keep each handwritten row as its own line. Mathpix returns handwriting as one inline block, `\( \begin{array}{l} 4x-7=2x+9 \\ 2x=16 \\ x=8 \end{array} \)`, and only `\[...\]` or `$$...$$` blocks were split into rows, so the whole working showed as a single "Line 1". A multi-row block (`array`, `aligned`, `gathered`, `split`, `align`) is now split by its rows whatever its delimiters.
- Keep the review panel after Check, Next or Save. The reload used to clear the original image and the recognized working; the last recognition of each answer box is now kept in the browser tab (sessionStorage, image downscaled to a JPEG) and shown again with the saved answer. A Free-text panel shows the working with the learner's corrections still marked. After a plain reload (F5), which brings back the answer Moodle saved last, the learner's newer unsubmitted working is put back into the answer box and its anchored boxes, as a browser keeps unsent form input. Restoring never logs a new recognition. On the quiz review page, and under a Free-text answer locked after Check, the original image is shown below the answer (the plugin now also loads on `mod/quiz/review.php`, without capture buttons).
- Never drop a trailing `, x \neq …` as a domain restriction. `y=2, x \neq 1` became `y=2` and `x \neq 1, y \neq 2` became `not(x=1)`, silently losing what the learner wrote; they are now `y=2,x#1` and `x#1,y#2`.
- Replace LaTeX commands only as whole commands: `\cdot`, `\times`, `\div`, `\ne`, `\to` and `\vert`. `\cdots` (a handwritten `…` that Mathpix keeps inside the formula) was cut into `\cdot` + `s`, so `a+2>0 \cdots` became `a+2>0*s`; it now stays `\cdots`, visibly unconverted, for the learner to remove. Likewise `\neg p` became `#g*p` and `A^{\top}` became `A^(->p)`; unknown commands now keep their backslash.
- Keep everything Mathpix marks as `\text{...}` as prose, even a misread word, and convert the maths on each side separately. `|x-1| \geq 0 \text{ f.) } 2x-4 \geq 0` ("より" misread as "f.)") lost `|x-1|` and became `>=02*x-4>=0`; it is now `` `abs(x-1)>=0` f.) `2*x-4>=0` ``. A leading word such as `\text{よって} x \geq 2` is kept instead of dropped. `e`, `i`, `or` and `and` stay inside the maths.
- When a prose label such as `Answer:` is missing from the recognized working, fill its answer box from the last mathematical line and ask the learner to check it. Specific labels such as `f(2)=` never guess.
- Accept full-width `：` and `＝` after anchor labels.
- Answer boxes filled from the recognized working now follow the learner's corrections to that working: editing `x=3` to `x=4` in the review text updates the final-answer box. A box the learner has typed in is never overwritten.
- When the last-line fallback cannot convert that line (e.g. `x>2, x=4`), say so and show the line, and clear the answer box so an answer left from an earlier attempt cannot be submitted against the new working. An answer the learner typed on the page is kept.
- Convert based logarithms with nested arguments, e.g. `\log_{2}(x(x-2))` and the typed `log_2(x(x-2))`, to `log(x*(x-2))/log(2)` instead of the invalid product `log_2*(x*(x-2))`.
- Keep a written `or`/`and` when one side is not a complete relation (often an OCR error such as `x-3` for `x=3`), so `x=-1 or x-3` stays visibly wrong instead of silently becoming `x=-1*x-3`.
- Read unbracketed function arguments as handwriting means them: `\sin 2x` is `sin(2*x)` (was `sin(2)*x`), `\sin\frac{\pi}{6}` is `sin(%pi/6)` (was `sin(%pi)/6`), `\sin x^{2}` and `\ln x^{2}` keep the power inside, and `\tan\theta`, `\ln|x|` and `\sin 30^{\circ}` are valid.
- Convert `\leqq`/`\geqq` (≦/≧), `\dfrac`, `\pm` inside an expression (STACK's `+-`), a leading `\Rightarrow`/`∴`, `{}_{n}C_{r}`/`{}_{n}P_{r}`, sets `\{1,2\}` and open intervals `x\in(a,b)`.
- Keep the right-hand side of a limit, sum or derivative (`\lim ... =1` was swallowed into the limit), and the text around a matrix (`|A|=ad-bc`).
- Treat a `cases` or `\left\{` block without conditions as a system of equations; it previously kept only its last equation or became a one-column matrix.
- Split a row holding two statements instead of reading it as one expression: `x-2>0 \quad x>2` was the false chain `x-2>0*x and 0*x>2`, and `x-2>0, \text{so} x>2` gave `s*o*x>2`. In Free text the prose word stays outside the maths: `` `x>0 and x-2>0`, so `x>2` ``.
- Keep two relations that Mathpix returned as separate formulas joined by a written `or`/`and` (`\(x=4\) or \(x=-2\)`) in one Free-text statement, `` `x=4 or x=-2` ``. They were marked as two statements, so only `x=-2` was read as the answer. A capitalised `Or`/`OR` is read as `or` too, in one formula or between two.
- Keep the variable the learner wrote: `x=2, 3` stays `x=2,3` and `x=\pm 2` is `x=+-2`. They were rewritten to the bare lists `[2,3]` and `[2,-2]`, which dropped `x=` and assumed the question wanted a list. Likewise `x=1, y=2` is no longer wrapped as `[x=1,y=2]`, and a system's last rows `y=1`, `x=2` no longer add a combined `[x=2,y=1]` row, which was also offered as the answer.
- Never turn `x=-1, x-3` (an OCR-damaged second solution) or `A=\{1,2\}` into a plausible list.
- Typed answers: fold full-width characters (`ｘ＝３`), `≧`/`≦` and superscript digits (`x²`), and accept `sin^2(x)`, `ln|x|`, `lg(x,2)` and `log(x,2)`.
- Never attach capture buttons to STACK radio, checkbox, dropdown or matrix inputs. Inserting into a choice overwrote the submitted option key, and every matrix cell received its own buttons.
- Load the plugin on the Moodle 4.x question preview page (`/question/bank/previewquestion/preview.php`); it previously appeared only in quiz attempts.
- Ask Mathpix not to keep learners' images and handwriting for model training (`improve_mathpix: false`).
- Unsupported LaTeX such as `\cup`, `\arg`, `\nabla` or `\mapsto` now stays visibly invalid in STACK instead of becoming a product of letters such as `A*c*u*p*B`.
- Fix answers STACK accepted but read differently from the handwriting: a subscript `a_{i}` is `a[i]` (was `a[%i]`); `\eta`, `\xi`, `\nu`, `\zeta`, `\kappa`, `\chi`, `\varepsilon` and `\varphi` are Greek letters (was e.g. `%e*t*a`); `\lfloor x\rfloor`, `\emptyset`, `\operatorname{Re}(z)`, `\lg x` and `\sqrt{3}i` convert; an integral with `\mathrm{d}x`, with a value after it (`\int_0^{\pi}\sin x\,dx=2`) or inside a fraction keeps its `int(...)`; a row joined by `\Rightarrow`, `\Leftrightarrow` or `\therefore` is split into its statements.
- Typed answers keep scientific notation (`2.5e-3` was `2.5*%e-3`), `%pi` and `%e` (were `%%pi`), `log10(x)`, `atan2`, `floor`, `signum`, `mod`, `gcd`, `true`/`false` and Greek names, and leave unknown function names such as `expand(x)` for STACK to judge.
- The release script refuses a release whose Moodle version number is not greater than the previous release's.
- Follow Mathpix's own split between prose and formulas: the review rows and the Free-text working now read the same formula delimiters (`$...$`, `\(...\)`, `\[...\]`, `$$...$$`). A row Mathpix returned as text, such as `For the logarithms to be defined,` or `Since`, is shown as text instead of a product of letters like `F*o*r*t*h*e*...`, and is never inserted or copied into the `process` input. A `$` Mathpix left unclosed still starts the formula, also in Free text (`the larger one is $x=3`).
- Remove case-specific OCR repairs (`\text{Finall} y`, `メニー` for `x=-`, `たす` for `です`) and the English keyword list used to guess prose; recognized text is shown as Mathpix returned it.
- Never attach capture buttons to a read-only or disabled answer box, such as on the review page or after an answer is locked by Check; a value inserted there was shown but never submitted.
- Fill answer boxes from the working without moving focus to them, so the cursor no longer jumps away from what the learner is doing and the on-screen keyboard no longer opens on a tablet.
- Send Mathpix requests through Moodle's HTTP client, so they use the site's outgoing proxy and HTTP security settings. Servers that reach the internet only through a proxy previously failed every recognition.

## 0.4.0-alpha - 2026-10-07

- Add research instrumentation v1 backend: a pseudonymised `local_hand2stack_event` table, the `event.php` batch endpoint, and server-side resolution of question, question-bank entry, question version and plugin version.
- Add site settings for research event logging (off by default) and a study ID, plus the `local/hand2stack:researchparticipant` capability for consenting learners.
- Declare research events in the privacy provider, with export and deletion by pseudonymous participant ID.
- Add the browser research logger: recognition, candidate selection, debounced edit commits, Hand2STACK and STACK validation, answer insertion, submission, observed feedback and revision events, batched and flushed with `sendBeacon` on submit and page hide.
- Record aggregate handwriting metrics (strokes, erases, undos, clears, pauses, writing time) without coordinates.
- Scope a question's Check to that question's trace, record Next/Previous/Save as saves that do not wait for feedback, recognise all Moodle question state classes, and log STACK validation once per validated value instead of on every MathJax repaint.
- Insert a recognized "x=3" as "3" when the answer box's own Syntax hint is the label "x="; values with a further relation or connective are inserted unchanged.
- Accept colon labels such as "Answer:" as anchors, matching them in the recognized row when the extracted maths has dropped the label.
- Convert "x=2 \\text{or} x=3" to "x=2 or x=3", treat unknown `\\operatorname{...}` words as prose, drop leading implication arrows from candidate rows, and keep the closing "$" of a document's last inline formula.
- Fix the privacy provider reporting contexts through a non-existent `contextlist::add_context()` method, and implement the user list provider.

## 0.3.2-alpha - 2026-10-04

- Add an optional hidden `process`/`processN` STACK textarea that records recognized mathematical steps in order.
- Keep process data synchronized with algebraic edits, validated values, and editable free-text working.
- Exclude prose, unpaired free-text delimiters, and generated summary rows from process data.
- Remove nested Mathpix math delimiters before MathJax rendering.
- Keep prose and embedded mathematics separate when Mathpix returns mixed-content lines.
- Normalize layout spacing and Unicode minus/equality characters consistently in structured display parts.

## 0.3.1-alpha - 2026-10-04

- Recover STACK syntax hints from the server when a saved or empty submission no longer exposes them in the page.
- Extract labelled results such as `f(2)=...` from recognized working and report each matched or missing target clearly.
- Add thin, medium, and thick handwriting pen sizes.
- Improve conversion of numbered result lines, approximation chains, and short LaTeX inequality commands.
- Preserve exact results when a trailing decimal approximation only restates the same answer.

## 0.3.0-alpha - 2026-10-04

- Rename the Moodle plugin identity from `local_stackinputhelper` to `local_hand2stack`.
- Rename the installed directory, namespaces, capabilities, settings, database table, AMD module, language files, routes, DOM identifiers, and logs to Hand2STACK.
- Copy plugin settings from the legacy component when Hand2STACK is installed alongside it.
- Treat this as a new Moodle plugin identity; administrators must follow the documented migration procedure from 0.2.x.

## 0.2.16-alpha - 2026-10-04

- Rename the public source directory, npm package, and release ZIP to Hand2STACK.
- Keep the installed Moodle directory and component identifier unchanged in the 0.2.x compatibility series.

## 0.2.15-alpha - 2026-10-04

- Preserve complete Mathpix document text through mobile-upload polling.
- Prevent stale recognition matches or concurrent learner edits from overwriting sibling STACK answers.
- Preserve prose and multiple mathematics regions in STACK free-text answers.
- Add a side-by-side source-image viewer with zoom and drag inspection for free-text review.
- Match labelled working such as `f(2)=...` to sibling STACK fields using their configured syntax hints.
- Improve logical-relation, approximation, interval, and multiline-environment conversion and previews.
- Highlight edits in free-text and algebraic ASCII review fields without changing submitted content.

## 0.2.14-alpha - 2026-09-26

- Keep the handwriting canvas and recognition panel within the Moodle question width, and preserve stroke geometry when surrounding layout changes.
- Validate edited ASCII on the server with STACK's parser before inserting it into the answer field.
- Prevent stale image, handwriting, and mobile results from replacing a newer recognition result.
- Serialize mobile polling, surface connection failures, and stop after repeated polling errors.
- Add configurable per-user recognition rate limiting and safe, actionable API error messages.
- Clean up document listeners, observers, polling timers, and hidden file inputs when a question is removed.
- Reject expired mobile sessions before the user takes a photo and associate candidate labels with their radio controls.
- Replace the combined OCR format dump with matching per-line ASCII editors and read-only LaTeX rows.
- Mark corrected OCR lines, support one-click restore, and debounce updates to the selected STACK preview without changing the selected line.
- Use a compact width for ordinary single-line STACK answer fields.
- Detect STACK free-text inputs and keep the complete multiline OCR working instead of selecting only one answer line.
- Insert Mathpix AsciiMath as an editable displayed-math block, with a LaTeX fallback when ASCII is unavailable.
- Preserve the existing line and partial-expression selection workflow for algebraic inputs.

## 0.2.12-alpha - 2026-09-18

- Rename the plugin to Hand2STACK.
- Keep `local_hand2stack` as the internal Moodle component name for upgrade compatibility.

## 0.2.11-alpha

- Synchronize the tested mobile, handwriting, eraser, and resizable-canvas implementation into the release source.
- Support Moodle installations hosted in a subdirectory by deriving fallback endpoints from `$CFG->wwwroot`.
- Add scheduled cleanup for expired mobile-upload sessions.
- Hide internal exception details from API clients while retaining server-side logging.
- Require Moodle 4.4 or later for the output hook API.

All notable user-facing changes to Hand2STACK are recorded here.

## 0.2.10-alpha - 2026-09-14

- Generate mobile-upload QR codes inside Moodle without sending session URLs to a third-party QR service.
- Dispose of document-level selection listeners whenever recognition results are replaced.
- Preserve line selection, partial formula selection, drag selection, and STACK preview behavior across result refreshes.

## 0.2.9-alpha - 2026-07-28

- Added server-side upload validation using the actual file contents rather than browser-provided MIME types.
- Rejects PHP upload errors, empty files, unsupported formats, malformed images, oversized files, and excessive image dimensions before OCR.
- Added a tag-driven GitHub Release workflow that publishes a Moodle-ready ZIP, generated changelog, and release notes.
- Expanded LaTeX-to-STACK conversion coverage for advanced and multiline expressions.

## 0.2.8-alpha - 2026-06-04

- Moodle-hosted Mathpix recognition and human confirmation workflow.
- Multi-line candidate extraction and mobile QR-code uploads.
- LaTeX-to-STACK conversion for common algebra, calculus, matrices, and structured answers.
