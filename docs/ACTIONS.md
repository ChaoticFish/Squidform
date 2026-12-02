# SquidForm actions and handlers

What happens when a page opens or is sent. Version 1.1.0. The JSON for each action is in [SCHEMA.md](SCHEMA.md#actions); this page explains how they run, and the PHP handlers.

## How actions run

- Each page has two lists: **When it opens** (`events.load`) and **When it's sent** (`events.submit`). The form also has lists that run after a staff edit or an approval decision (`on_edit`, `on_approve`, `on_reject`, `on_return`; email only).
- Actions run in order. An action with `when` runs only if its condition holds; `disabled: true` switches it off without deleting it.
- Each result is **success**, **fail** or **skipped**, and a later action can depend on it: `{"action": "a_save", "is": "success"}`.
- **A failed action doesn't stop the send.** The answers are still saved (if a Save action ran), the person sees the normal message, and the failure and its reason go to `administrator/logs/com_squidform.log.php` (since 1.1.0) and to the submission's action trail (Developer Tools). Use an `action` condition to react, for example a different message when an email failed.
- A **Blocked list** handler or a handler that throws `Handler\Refused` does stop the send: the person goes back to the page with their answers kept and the message shown.
- **One transaction per page:** everything a page's actions write to the database is saved together or not at all. Emails, files and other side effects wait for the commit (`Context::afterCommit`), so a failure never leaves an email about answers that weren't saved.
- **Busy database (1.1.0):** if MariaDB/MySQL reports a deadlock or lock wait timeout, the whole page's actions run again, up to three times, with a short random pause. That's safe because nothing left the server before the commit. Each retry is noted in the log.
- Test mode changes where emails go (only to the tester, marked [TEST]) and marks the submission as a test; counters use a separate TEST- sequence.

## The actions

| Action | What it does | Good to know |
|---|---|---|
| **Save the answers** (`save_data`) | Saves the submission into the form's own data tables | Put it before actions that need the saved submission (`{submission:ref}`, PDFs). Anonymous forms save without an account or IP |
| **Send an email** (`email`) | Email to fixed addresses, or routes chosen by the answers | Addresses that come from the answers are refused unless the admin allows it (Options → Security); `{handler:…}` and `{session:…}` values are trusted for recipients. `attach_pdf`, `attach_csv` (no IP address) |
| **Send a confirmation** (`confirm_email`) | A copy to the address the person typed | Only to that one address, from the site's own address, within the rate limit. Not on Hard anonymous forms |
| **Show a message** (`message`) | The text people see after sending | `stop` ends the list; `hide_form` hides the form |
| **Go to a page** (`redirect`) | Sends people to another page | This site only, unless the admin allows outside addresses; never `javascript:` and the like |
| **Read data** (`read_data`) | Reads a table on the read allow-list and fills fields or values | Typically under When it opens. Columns checked against the real table, values bound |
| **Run PHP handler** (`run_php`) | Runs one handler | One action runs one handler; add another action to run more |

Add-ons can add action types through `onSquidformActionTypes` (see [DEVELOPER.md](DEVELOPER.md)).

## PHP handlers

PHP is never stored in a form and never typed in the builder. A handler is a PHP class in a file on the server:

- **Starter handlers** come with SquidForm (`admin/src/Engine/Handler/Starter`), are updated with it and are listed in its checksums. Each is off until an admin ticks it in **Options → Developers → Starter handlers** (none at install).
- **Your own handlers** go in the handler folder (`administrator/squidform-handlers`), one class per file named after it (`TicketNumber.php`, namespace `SquidFormHandler`). `TicketNumber-example.txt` there shows how. Check this server explains a file that's half renamed (`NextNumber-example.php`).

A handler implements `Handler\HandlerInterface` (or extends `Handler\AbstractHandler`): `label()`, `description()`, `settings()` (names and the hint shown in the builder) and `run(Context $ctx, array $settings): ActionResult`. In `run()`:

- Read answers from `$ctx->data`; put values for later actions in `$ctx->vars` (`{var:name}`).
- `$this->share($ctx, 'name', $value)` makes a value you worked out on the server available as `{handler:name}`, which is **trusted** (it may choose email recipients). Never share something a person typed.
- `throw new Handler\Refused('message')` sends the person back to the page with that message and their answers kept.
- Anything that leaves the server (files, other systems) goes in `$ctx->afterCommit[] = fn () => …;` so it happens only once the answers are saved, and only once even if the database asks for a retry.

## Starter handlers

### Blocked list (`BlockedList`)

Stops the form being sent when an answer is (or, if you choose, isn’t) on your list, with your own message. Put it first under “When it’s sent”.

| Setting | What it is |
|---|---|
| `field` | Field to check (a field key) |
| `list` | The list: values, @domains or patterns with *, separated by commas |
| `allow` | Only these are allowed? (yes or no, default no) |
| `message` | What the person sees (default: That answer can’t be used here.) |

### Look up a person (`LookUpPerson`)

Finds a site user by an answer (email, username or a user field such as an employee number); their name and email go in {var:person_name} and {var:person_email}. Signed-in visitors only, unless you allow guests.

| Setting | What it is |
|---|---|
| `from` | The answer to look up (a field key) |
| `by` | Match it against: email, username, or a Joomla user field’s name (e.g. employeenumber) |
| `name_into` | Put their name into field (key, optional) |
| `email_into` | Put their email into field (key, optional) |
| `guests` | Guests too? (yes or no, default no) |

### Next number (`NextNumber`)

A running number such as REQ-2026-0042, in {var:number}. Put it on the last page, under “When it’s sent”, before Save data.

| Setting | What it is |
|---|---|
| `prefix` | Starts with (letters and digits, e.g. REQ) |
| `digits` | Digits in the number (default 4) |
| `yearly` | Start again each year? (yes or no, default yes) |
| `var` | Name for the value (default number) |
| `field` | Save into field (a field key, optional) |

### Session user (`SessionUser`)

Fills every field whose key matches a session value (f_employeenumber ← abcdefuser.employeenumber). Under “When it opens” it fills empty fields; under “When it’s sent” on the last page it locks them.

| Setting | What it is |
|---|---|
| `session` | Session name (as listed in Options; empty = the first one listed) |
| `prefix` | Field keys start with (default f_) |
| `only` | Only these session values (names separated by commas; empty = all) |

### Take turns (`TakeTurns`)

Picks the next member of a user group in turn; their email is {handler:assignee_email} (usable as an email’s To), their name {handler:assignee_name}.

| Setting | What it is |
|---|---|
| `group` | User group (its title) |
| `field` | Save their name into field (a field key, optional) |

### Tidy text (`TidyText`)

Trims spaces, writes names in Proper Case, lower-cases emails and formats US/Canada phone numbers. Put it before Save data.

| Setting | What it is |
|---|---|
| `trim` | Trim spaces in these fields (keys, or all) |
| `names` | Proper Case in these fields (keys; a Name field covers every part) |
| `emails` | Lower-case these email fields (keys) |
| `phones` | Format these Phone fields (keys; US/Canada numbers) |

### Working days (`WorkingDays`)

A due date N working days on (no weekends or listed holidays), in {var:due}.

| Setting | What it is |
|---|---|
| `days` | How many working days (e.g. 5) |
| `from` | Count from this date field (a field key; empty = today) |
| `holidays` | Holidays, as YYYY-MM-DD separated by commas |
| `format` | Date format (PHP date letters, default j F Y) |
| `var` | Name for the value (default due) |
| `field` | Save into field (a date field key, optional; saved as YYYY-MM-DD) |

### Write a file (`WriteFile`)

Adds each submission to a CSV or JSON-lines file in the folder your admin set (outside the website). Put it after Save data.

| Setting | What it is |
|---|---|
| `format` | csv or json (default csv) |
| `fields` | Only these fields (keys separated by commas; empty = all) |
