# SquidForm security

For IT and security reviewers: what SquidForm stores and how it is kept safe. Version 1.1.0. Each release also ships `squidform-<version>-IT-review.md` and `squidform-<version>-SHA256SUMS.txt`; the template is [IT-REVIEW.md](IT-REVIEW.md).

## What SquidForm stores, and where

Everything SquidForm keeps is in the Joomla database and one upload folder. Each form’s answers live in that form’s own tables, so access can be granted, backed up or archived per form.

| **What**                                       | **Where**                                                  | **Notes**                                                                                                                      |
|------------------------------------------------|------------------------------------------------------------|--------------------------------------------------------------------------------------------------------------------------------|
| Form definitions and every published version   | `#__squidform_forms`, `#__squidform_form_versions`         | JSON. No server code                                                                                                           |
| Answers                                        | `<prefix>_sfd_<alias>`, plus one table per repeating group | One row per submission; one column per field                                                                                   |
| Edit history                                   | `<prefix>_sfd_<alias>__history`                            | Every changed answer, old → new                                                                                                |
| Who sent it, when, status, language, test flag | `#__squidform_submissions`                                 | User id and IP address. The IP is shown on the admin page only, never exported. Empty on anonymous forms (see Anonymous forms) |
| Approval trail and queue                       | `#__squidform_approvals`, `#__squidform_approval_queue`    | Every decision with its comment                                                                                                |
| Activity (audit)                               | `#__squidform_audit`                                       | Views, exports, downloads, approvals, deletions. Append-only                                                                   |
| E-signatures                                   | `#__squidform_signatures`, `#__squidform_esign_events`     | The signed record, its SHA-256 and seal, and an append-only trail                                                              |
| Saved-for-later drafts                         | `#__squidform_resume`                                      | Deleted after the set number of days                                                                                           |
| Rate-limit counts                              | `#__squidform_rate`                                        | Hashed keys only; kept a day                                                                                                   |
| Uploaded files                                 | The upload folder                                          | Random names, no extensions; served only through a permission-checked download                                                 |
| ChronoForms imports                            | `#__squidform_imports`                                     | Field map and report. ChronoForms’ own tables are only read                                                                    |

Since 1.0.2, `#__squidform_counters` holds one running number per form for Next number and Take turns (no answers).

Since 1.1.0:

- `#__squidform_identity`: who sent each answer to a **Soft** anonymous form (account, IP, time), kept apart from the answer. Only Super Users see it, on the admin submission page.
- `#__squidform_answered`: for one response per person on anonymous forms, a count per person keyed by a keyed hash (HMAC with the site's secret) of their account or invitation. No answer ids, no times.
- `#__squidform_invitations`: who is invited to a by-invitation form: address, account, when sent, whether answered (and when, except on Hard forms). Only the SHA-256 of each one-time link is kept.

**Read, never written:** Joomla users, groups and user fields (to show or hide parts of a form for the person), and session values an admin lists. SquidForm never creates or changes users, groups or fields.

**Retention.** Nothing is deleted automatically. Archiving keeps everything (tables are renamed `_sfa_`). Permanent deletion works only on archived items, needs its own permission and a typed confirmation, and leaves one content-free line in the log. Uninstalling keeps all data.

## Anonymous forms

A form builder can make a form **Soft** or **Hard** anonymous (Settings → Anonymity). What changes on the server:

- **Soft:** the submission row keeps no user id and no IP (`user_id` 0, `ip` empty), nor do its file rows, nor its Activity rows; who sent it is in `#__squidform_identity`. Form managers, exports, lists, PDFs, the site viewer and the add-on reader (`Api\Submissions`) never see it. Super Users (core.admin) see it on the admin submission page, never on the site.
- **Hard:** nothing about who sent it is stored anywhere: no user id, IP or language, and no `#__squidform_identity` row. The date is stored only as the day, the Monday of the week, the first of the month, or a fixed date (2000-01-01), as the form says; never a time. Activity records neither the answer arriving nor anyone opening or downloading it.
- **Both:** approvals and e-signatures are refused, because an approver has to know whose request it is and a signature exists to say who signed; either would show the form's managers who sent the answer, which is what anonymity promises they won't see. A Hard form also can't send a confirmation email. Anonymous forms aren't listed in My submissions. **Most per signed-in person** counts from `#__squidform_answered`.
- **Changing level** only goes up (none → Soft → Hard). On a form with answers, Save needs the new level typed (SOFT or HARD) and converts the existing answers in the same database transaction as the new form version, so a failure leaves neither. The change is a line in Activity.

**What it doesn't cover.** Submission ids still go up in order in the database, so someone with database access and the web server's logs could line answers up with visits ("server logs aside" is part of the promise). The web server's own access logs and database backups made before a conversion are outside SquidForm. What people type can name them, and a form builder can still fill a field from the account: **Check before it goes live** warns about that on anonymous forms.

## How it’s kept safe

Two rules come first: SquidForm **never runs code stored in the database or sent in a request**, and it **never makes an outbound connection**. Every control below has an automated test.

| **Threat**             | **What SquidForm does**                                                                                                                                                                                                                                                             |
|------------------------|-------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| Code injection         | No `eval`, no unserialising input, no dynamic includes. Conditions, placeholders and calculations are data read by fixed code; formulas go through a small parser, never PHP or JavaScript. The build refuses a package containing `eval(`, `shell_exec`, `proc_open` or `passthru` |
| SQL injection          | Joomla’s query builder with bound values only. Table names must be on an admin allow-list (empty at install); column names are checked against the real table. Sensitive Joomla tables and SquidForm’s own tables can never be used                                                 |
| Cross-site scripting   | Every value escaped on output. All HTML (text blocks, messages, formatted-text answers) goes through one allow-list; `script`, `style`, `iframe`, `svg` and the like are removed with their content                                                                                 |
| Forged requests        | Joomla’s token on every submit and every admin action; every task re-checks the permission                                                                                                                                                                                          |
| Bots and replays       | A honeypot, a signed one-time page token tied to the visitor’s session, minimum fill time, maximum form age, rate limiting, and an offline human check                                                                                                                              |
| Tampered answers       | Every answer re-checked on the server: required fields, choices against the real list, calculations worked out again, hidden fields’ answers removed, locked values put back                                                                                                        |
| Email abuse            | Typed-in addresses can’t choose recipients unless an admin allows it; header-injection characters stripped                                                                                                                                                                          |
| Open redirects         | Only this site’s own addresses; `javascript:`, `data:` and `file:` always refused                                                                                                                                                                                                   |
| Malicious uploads      | A type allow-list plus a fixed never-list (programs, scripts, web pages, SVG); content checked against the extension; optional ClamAV; random names; served only as a download with `nosniff` and a sandboxing CSP                                                                  |
| Spreadsheet formulas   | Exported CSV cells starting with `=`, `+`, `-` or `@` are made into text                                                                                                                                                                                                            |
| Access to answers      | Reading needs View Submissions on that form; managing forms isn’t enough. Site links use random references, and “not allowed” looks the same as “not found”                                                                                                                         |
| Lost or doubled data   | Each page’s actions run in one transaction; email is sent only after the commit. A double-click is never saved twice                                                                                                                                                                |
| Untrusted browser code | A form’s own JavaScript runs only in visitors’ browsers, never on the server or in the admin preview, and goes through Joomla’s asset manager so a CSP nonce applies. Only trusted staff should edit forms                                                                          |

**Reviews.** Pre-release security passes at 0.1.0, 0.12.0, 1.0.0, 1.0.2 (the starter handlers) and 1.1.0 (anonymity and invitations) covered SQL injection in every query built from strings, cross-site scripting in every template, the token and permission on every task, file handling and email recipients. Every finding was fixed before release and has a regression test.

**Known limits.** Behind an unlisted reverse proxy, every guest shares one IP address. The proof-of-work check slows bots but doesn’t stop a determined one. E-signatures use the server’s clock and the site’s secret: someone with database access *and* the secret could forge one. Exported files leave SquidForm’s control once downloaded.

**Added in 1.1.0.** Invitation links are 48 random hex characters, work once, and only their SHA-256 is stored; sending again replaces the link. Invitation lists need Edit on the form, and their screen checks the token and the permission on every task. When two saves collide in the database (a deadlock), the save is tried again up to three times; it's safe because emails, files and other side effects only happen after the save is committed. The 1.1.0 security pass covered every new query, template and task (one fix: an anonymous form now warns about `{user:…}` and `{session:…}` in its actions).

## Running on a closed network, and the review



## Reporting a problem

Report security problems to Chaotic Fish Design privately, not in a public GitHub issue. Include the version and how to reproduce it.
