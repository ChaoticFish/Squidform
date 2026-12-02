# Testing SquidForm

Version 1.1.0. Every release is tested on two real Joomla sites with Playwright, then hand-tested by Chaotic Fish Design from a checklist (`docs/test-checklist-<version>.md`).

## The test sites

| Site | Joomla | Address | Database |
|---|---|---|---|
| J6 | 6.2.0 | http://127.0.0.1:8080 | `j6` |
| J5.4 | 5.4.10 | http://127.0.0.1:8081 | `j54` |

Both run on PHP's built-in server (PHP 8.3, four workers) with MariaDB 10.11, Joomla's default Cassiopeia and Atum templates, table prefix `jos_`, and admin user `admin`. Mail never leaves the machine: `tests/tools/fakesendmail.sh` is PHP's `sendmail_path` and writes each message to a file in `$MAILDIR`, where the suites read it.

The sites live only in the workspace that built them; a new workspace has to set them up again: install Joomla 6.2 and 5.4 with MariaDB, set the admin password (`ADMIN_PASS`, default in `tests/lib.mjs`), install the SquidForm zip, and install the test-only plugins below (switched off). Then:

```bash
tests/tools/up.sh &           # MariaDB + both sites (keep the shell alive)
tests/tools/deploy.sh         # copy the source into both sites (SITES=… for one)
cd tests && npm install       # Playwright and axe, once
node e2e.mjs                  # one suite on J6
BASE=http://127.0.0.1:8081 node e2e.mjs   # the same on J5.4
tools/run-all.sh 8080 > j6.log            # every suite on one site
```

`deploy.sh` copies the component, modules and plugin over the installed files (including the language files Joomla keeps in the component folders), so a change can be tested without building a zip. Before a release, the real zip is installed over the previous version with Joomla's installer and every suite is run against that installed copy.

`FULL=1` prints more of an error; `KEEP=1` (some suites) leaves test forms in place.

## Test-only fixtures (never shipped)

- `fixtures/plg_squidform_hooktest`: answers every add-on hook with a good entry and a broken one (`e2e-hooks.mjs` switches it on).
- `fixtures/plg_system_sftestsession`: plays a sign-on script that puts values in the session (`e2e-015.mjs`).
- `fixtures/handlers/FakeDeadlock.php`: a handler that fails with the database's deadlock error once, to test the retry (`e2e-fixes2.mjs` copies it in and removes it).
- `fixtures/chrono`: ChronoForms 7 and 8 backups for the importers.
- `tools/fake-clamav`, `tools/fakeclamd.mjs`: stand-ins for ClamAV's program and daemon (`e2e-scanner.mjs`).
- `tools/sf.php`: makes, saves and deletes forms and reads the database for the suites.

## The suites

Each prints `PASS`/`FAIL` lines and ends with `N pass, M fail`. Accessibility checks use axe with the WCAG 2.0/2.1 A and AA tags; serious and critical problems fail, and so does any contrast problem.

| Suite | What it covers |
|---|---|
| `e2e-015.mjs` | 0.15.0 features: session data (read only, allow-listed; values never sent to the page; locked prefill; trusted for recipients; rules judged on the server), the built-in starter handlers (off until ticked in Options), and |
| `e2e-activity.mjs` | Activity (0.13.0): the audit trail across forms. Viewing, PDF, archive and restore show up with who did it; filters by form, kind, person and date; a person only sees the forms they may view submissions of; never an IP a |
| `e2e-anon.mjs` | Anonymity (1.1.0): Soft and Hard. - The definition check: what an anonymous form can't have. - Soft: no account or IP on the answer, its files or its Activity; who sent it is in   #__squidform_identity, shown to Super Us |
| `e2e-approvals.mjs` | Approvals (0.5.0+): a chain of steps (a named person, then a group only when a condition holds), who may act (not the submitter, not anyone else, not on a stale page), approve / return / reject with comments, the emails, |
| `e2e-behaviour.mjs` | Behaviour (0.10.x): skip pages (and their answers dropped), open and close times, a limit in total and per person, Read data from an allow-listed table (values bound, never written into SQL; refused when the table isn't  |
| `e2e-builder.mjs` | The visual builder: a new form from a starter, adding fields from the palette, their settings (label, required, choices, show only when), moving, duplicating, deleting, Undo/Redo, the JSON view in step with the builder,  |
| `e2e-choices110.mjs` | 1.1.0 choice features: - "Other" with its own box ({key}_other): shown only while Other is picked, needed then,   stored, in {data:_all}, translatable; works on radios, tick boxes and dropdowns. - "None of the above" goe |
| `e2e-dark.mjs` | Dark mode in Preview (0.15.0+): the Light and Dark buttons switch the form without changing the admin's own theme (and say which is on), every look reads in both (axe, contrast included), and the choice is remembered in  |
| `e2e-dates.mjs` | Date limits (0.13.0): today-relative min and max, weekdays only, office hours for a date and time, "after another date by N days", a date range's shortest and longest, all checked on the server (the browser's own checks  |
| `e2e-export.mjs` | Export (0.2.0): CSV and JSON, labels or keys, columns picked, repeater rows, never the IP address, formula-looking cells defused, audited, and only for people allowed to export that form.  |
| `e2e-fields.mjs` | Every field type (the "Every field type" sample, human check off): each one takes a good answer and stores it in the right shape; and the server turns away a bad answer for each kind of rule even when the browser's check |
| `e2e-fixes.mjs` | 1.0.0 / 1.0.1 fixes, kept from coming back: - Consent terms and the "I agree" label can be translated (1.0.1). - The Chaotic look's paint splat doesn't sit on the last language tab (1.0.1),   at desktop and phone widths. |
| `e2e-fixes2.mjs` | 1.0.2's hardening, kept from coming back: - Next number never repeats: two people sending at the same moment, and   after a submission is deleted; test mode has its own counter. - Blocked list can't be dodged with look-a |
| `e2e-fixes3.mjs` | Fixes and additions from 1.0.3 on, kept from coming back: - {AUTO_FIELDS} (any case) works as {data:_all} in emails and messages, and   the ChronoForms importer turns it into {data:_all} (1.0.4; Fishie's report). - Text  |
| `e2e-guard.mjs` | Permissions: an administrator (Manager) gets only what each form's permissions give them. View Submissions per form (list, detail, Activity), Export, Archive, Permanently Delete, and the screens kept for Admin on SquidFo |
| `e2e-hooks.mjs` | Add-on hooks (0.13.1–1.0.3), with the test-only plugin in fixtures/plg_squidform_hooktest (switched on only for this suite). Each hook's good entry is used; its broken entry is left out without breaking anything: actio |
| `e2e-import.mjs` | Moving in from ChronoForms 8 (0.12.0+) and importing submissions from CSV. From a backup file (ChronoForms' own demo forms) and from this site's ChronoForms tables, with the data log as submissions. PHP never comes acros |
| `e2e-import7.mjs` | Moving in from ChronoForms 7 (0.12.1+), from backup files: ChronoForms 7's own demo forms. Forms arrive unpublished with a report; a listing becomes another form's viewer settings or is reported; connected dropdowns and  |
| `e2e-invite.mjs` | One response per person (1.1.0): - By invitation: people added from pasted addresses, a CSV file and user groups;   one-time links emailed (only their SHA-256 kept); sending again replaces the link;   the link works once |
| `e2e-lang.mjs` | Visitor languages (0.15.0): language tabs (a real <nav> with aria-current and hreflang), switching keeps what's typed, the form's own translations (labels, help, choices, messages; missing ones fall back to as written),  |
| `e2e-layout.mjs` | Layout: the 12-column grid (fields side by side on a wide screen, stacked on a phone, no sideways scrolling), boxed and collapsible sections (a collapsed section opens when something in it needs fixing), text blocks (all |
| `e2e-looks.mjs` | Looks (0.14.1+): Simple, Elegant, Chaotic, Civic and Friendly, per form or the site's default, each in the template's light and dark mode: the classes, the theme CSS only when needed (and only from this site), and no axe |
| `e2e-module.mjs` | Modules: the SquidForm form module (a form in a module position, sent from any page, alongside a {squidform} tag on the same page) and the SquidForm Viewer module (a viewer menu item's list in a position, with its own co |
| `e2e-more.mjs` | Save and finish later (0.11.0+): a signed-in person's draft (any page, nothing checked yet) comes back when they open the form again; Start over throws it away; sending deletes it. A guest is emailed a link (only its SHA |
| `e2e-named.mjs` | Calculations and named values (0.10.0, 0.13.0): the formula language (arithmetic, if, round, min/max/avg/count over a repeater, days, age), worked out again on the server whatever the browser sends; a named value isn't s |
| `e2e-output.mjs` | Output (0.11.0+): emails by answer (routes, first or all), recipients from answers refused unless Options allow them, the confirmation email to the address typed (always just that one, the site as sender), a CSV and a PD |
| `e2e-parts.mjs` | Fields made of parts (0.8.1+): name, US and international address, and phone with country code. Which parts are needed (when required, or once any part is filled in), the US state list and ZIP rule, the default country a |
| `e2e-picks.mjs` | Choices (0.9–0.13): lists from a file (JSON/CSV/TXT in the option folder only), a list that depends on another answer (worked out again on the server), places per choice ("(full)", "3 places left", and a race for the l |
| `e2e-review.mjs` | Check your answers (0.10.0): a review page after the last page, Change buttons that go back to a page, private answers left out, and Send.  |
| `e2e-samples.mjs` | The sample forms (Start from…): every one passes the definition check, renders on the site with no PHP warnings, passes axe on its first page, and its JSON stays plain (no PHP, no outside addresses).  |
| `e2e-scanner.mjs` | The optional scanner add-on (plg_squidform_scannertools): Check this server sees it; "Test with the EICAR file" reaches the daemon and the program and is reported found; "ClamAV program" mode scans uploads (clean kept, i |
| `e2e-security.mjs` | Security: the human checks (honeypot, signed one-time token, fill time, age, replay, session binding), rate limiting, tampered answers (choices, locked prefill, unknown keys), escaping, SQL-looking input, access levels,  |
| `e2e-storage.mjs` | Storage (0.4.0+): each form's answers in its own tables (sfd_<alias>, one per repeater, a history table), typed columns, columns never dropped or renamed by a form change (retired instead; a new column when the kind of v |
| `e2e-uploads.mjs` | File uploads (0.9.0+): a good file is checked, stored under a random name in a folder with deny-all files, kept pending until the form is saved, then attached. Refused: a type the field doesn't allow, a type that's never |
| `e2e-userdata.mjs` | Joomla user data, read only (0.14.0): show and hide by user group and by a Joomla user field (worked out on the server; the browser never gets the field's value), a list from a user field's own choices, the person picker |
| `e2e-viewer.mjs` | The site viewer (0.3.0+): who sees which submissions, columns and filters, search by reference, sorting, the detail page by uid, editing your own, export from the site, archive, and never the IP address.  |
| `e2e.mjs` | Core: a form renders, checks answers on the server, pages forward and back, shows/hides by answer (and drops hidden answers), repeats rows, works out a calculation, saves, emails after the save, and shows up in the admin |
| `a11y-100.mjs` | Accessibility of every SquidForm admin screen in Atum's light mode (axe: serious, critical and contrast). The same list runs in dark mode in a11y-dark.mjs.  |
| `a11y-dark.mjs` | Accessibility of every SquidForm admin screen in Atum's dark mode (axe: serious, critical and contrast). The same list runs in light mode in a11y-100.mjs.  |
| `a11y.mjs` | Accessibility of every site page SquidForm makes (axe: serious, critical and contrast), plus the keyboard: every page of a long form, its error summary, Check your answers, the thank-you message, the "finish later" email |

`a11y-screens.mjs` is the list of admin screens and states the two admin accessibility suites walk through.

## 1.1.0 results

Installed from `pkg_squidform-1.1.0.zip` over the previous version on both sites: every suite passed, 1,094 checks on Joomla 6 and 1,094 on Joomla 5.4.

## Not automated

- A real ClamAV, a real mail server and a site behind a proxy (the stand-ins cover SquidForm's side).
- Screen readers: axe and the keyboard checks don't replace a person with NVDA, JAWS or VoiceOver; new kinds of field should get that check by hand (see [ACCESSIBILITY.md](ACCESSIBILITY.md)).
- PHP compatibility across 8.2–8.5 (`PHPCS=… ./build.sh` runs PHPCompatibility when it's installed).
