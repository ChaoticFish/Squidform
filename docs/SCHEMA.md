# SquidForm form definition (schema 1)

A form is one JSON document: what the builder's **JSON** tab shows and **Export forms** writes. SquidForm checks every definition when it's saved or imported (`Engine\Schema::validate`) and refuses one with problems, listing each in plain words. This page is the reference; the builder writes all of it for you.

Rebuilt for 1.1.0 from the code after the original was lost (2026-11-20). Where this page and the code disagree, the code (`admin/src/Engine/Schema.php`) is right: please report it.

```json
{
  "schema": 1,
  "settings": { "success_message": "Thanks!" },
  "pages": [
    {
      "key": "p1", "title": "Your request",
      "fields": [ { "key": "f_name", "type": "text", "label": "Your name", "rules": { "required": true } } ],
      "events": { "load": [], "submit": [ { "key": "a_save", "type": "save_data", "config": { "target": "submissions" } } ] }
    }
  ],
  "approval": { },
  "viewer": { },
  "translations": { },
  "on_edit": [], "on_approve": [], "on_reject": [], "on_return": []
}
```

## Keys

Every page, field and action has a `key`: a letter first, then letters, digits or `_`, at most 64 characters, used once in the form. Field keys become database columns, so changing one after the form has answers starts a new column (the old answers stay under the old one). The builder makes `f_…` keys for fields, `a_…` for actions and `p…` for pages.

## `settings`

| Key | Value | Since |
|---|---|---|
| `submit_label` | Text of the last page's button | |
| `success_message` | Text shown after sending, when no action shows a message | |
| `show_title`, `intro` | Show the form's title; text above the form | |
| `rate_limit` | `false`, or `{"max": 1–1000, "minutes": 1–1440}`: sends per visitor | 0.6.0 |
| `captcha` | Which captcha (Joomla captcha plugins; the built-in proof-of-work by default) | |
| `css`, `js` | Your own CSS and JavaScript, up to 50,000 characters each; can't contain `</style`, `</script` or `<!--`. The JavaScript runs only in visitors' browsers | 0.9.0 |
| `opens`, `closes` | `"2026-12-31T17:00"` in the site's time zone; `closes` after `opens` | 0.10.0 |
| `max_submissions` | 1–1,000,000 answers in all | 0.10.0 |
| `max_per_user` | 1–1,000 per signed-in account (guests aren't counted). On anonymous forms counted from the "has answered" list | 0.10.0 |
| `before_message`, `closed_message`, `full_message`, `user_message` | What people see before it opens, after it closes, when it's full, when they've sent enough (up to 5,000 characters) | 0.10.0 |
| `review`, `review_title`, `review_intro` | A "check your answers" page before sending | 0.10.0 |
| `save_later`, `save_later_guests` | Save and finish later (signed in; guests by emailed link) | 0.11.0 |
| `copy_pdf` | Offer a PDF copy after sending | 0.11.0 |
| `look` | `simple`, `elegant`, `chaotic`, `civic`, `friendly` (`plain` still means simple); leave out for the site default | 0.14.1 |
| `test_mode`, `test_email` | Test mode; where its emails go when nobody is signed in | 0.15.0 |
| `languages` | Visitor languages this form offers, from the installed packs (`en-GB`, `es-ES`, `fr-FR`, `de-DE`, `eo-XX`, `en-XC`, `en-XF`, `en-XD`, plus add-on packs) | 0.15.0 |
| `shared_fields` | Field keys other forms may use as choices (`options.form`); top-level fields only | 1.0.3 |
| `anonymity` | `"soft"` or `"hard"`; leave out for none. See below | 1.1.0 |
| `anonymous_dates` | With Hard only: `day` (default), `week`, `month`, `none` | 1.1.0 |
| `invitations` | `true`: only invited people can answer, once each | 1.1.0 |
| `invite_url` | A page on this site the invitation link opens (empty: the form's own page) | 1.1.0 |
| `invite_message` | What people without an invitation see (up to 5,000 characters) | 1.1.0 |
| `once_per_browser` | `true`: a browser that has sent it is told it has answered | 1.1.0 |
| `debug` | Developer tracing (needs Developer Tools permission to see) | |

Your own values (**Settings → Your own values**, `{setting:name}`) are kept under `settings` too.

### Anonymity (1.1.0)

- **Soft:** the submission row, its files and its Activity keep no account or IP; who sent it goes to `#__squidform_identity`, which only Super Users see (admin submission page).
- **Hard:** who sent it is never stored; the date is kept only as the day, week (its Monday), month, or a fixed `2000-01-01` (`none`), with no time; Activity doesn't record the answer arriving or anyone opening it.
- **Not allowed** on an anonymous form: an `approval` block; an e-signature (`esign` on a signature field); on Hard, a `confirm_email` action. Why: an approver has to know whose request it is, and a signature exists to say who signed; either would show the form's managers who sent the answer.
- **Warnings** (Check before it goes live, both levels): a field filled from the account or session (`prefill`/`default` with `{user:…}`, `{session:…}`, `{profile:…}`), a `user` field, and actions using `{user:…}`, `{session:…}` or `{submitter:…}` (a `confirm_email` is fine).
- The level only goes up. Saving a higher level on a form with answers needs the level typed (`SOFT`/`HARD`) and converts the existing answers.

## `pages`

A non-empty list. Each page:

| Key | Value |
|---|---|
| `key`, `title` | The page's key and the title people see (tabs, progress line) |
| `fields` | List of fields (below). A `section` holds its own `fields` (one level; no sections in sections) |
| `events` | `{"load": [actions], "submit": [actions]}`. `load` runs when the page opens (read data, prefill); `submit` when it's sent |
| `show_if` | A condition: skip this page when false. Not on the first or last page |
| `shuffle_sections` | `true`: this page's sections in random order per person (fields outside sections stay put). 1.1.0 |

## Fields

### Common to every field

| Key | Value |
|---|---|
| `key`, `type`, `label` | |
| `help` | Hint under the label |
| `placeholder` | Example text in the box |
| `default` | Starting value; may be a placeholder (`{user:email}`, `{date:Y-m-d}`) |
| `prefill` | A placeholder that fills it (`{user:email}`, `{session:abcdefuser.employeenumber}`) |
| `readonly` | Can't be changed by the person |
| `prefill_lock` | A prefilled value can't be changed; it always comes from the server (on by default for signed-in and session prefill) |
| `editable` | `false`: staff can't change this answer when editing a submission |
| `show_if` | A condition; a hidden field isn't required and isn't saved |
| `rules` | Checks, below |
| `width` | 1–12 columns (12 = full width) |
| `css_class` | Up to 10 class names |
| `url_param` | Fill it from the web address: `"dept"` for `?dept=HR` (simple types only; not in repeating groups; each name once) |
| `autocomplete` | The HTML autocomplete token |

### `rules`

`required`; `min_length`, `max_length` (text); `min`, `max`, `step` (numbers, sliders); `pattern` and `pattern_message` (a regular expression, checked for safety: no back-references or runaway repeats); `min_selected`, `max_selected` (several choices); dates: `min`, `max` as `"2026-12-31"`, `"today"`, `"today+2"`, `"today-30"`; `weekdays` (`[1,2,3,4,5]`, 1 = Monday); `hours` (`{"from": "09:00", "to": "17:00"}`, date-and-time only); `after` (`{"field": "f_start", "days": 1}`, an earlier date field).

### Types

| Type | Builder name | Own keys |
|---|---|---|
| `text` | Text (one line) | `mask` (9 digit, a letter, * either), `hide_input`, `counter`, `confirm` (ask twice; not in repeaters) |
| `textarea` | Text box | `counter` |
| `editor` | Formatted text | `allowed_tags`, `allowed_attributes` (can only narrow SquidForm's list), `html_note` (up to 500 characters) |
| `email`, `url`, `tel` | Email, Web address, Phone | `confirm` (email) |
| `phone` | Phone with country code | `default_country` ("US") |
| `number` | Number | `decimals` 0–10, `thousands` |
| `date`, `time`, `datetime`, `daterange` | Date, Time, Date and time, Date range | `min_days`, `max_days` (date range) |
| `select`, `radios`, `checkboxes`, `multiselect` | Dropdown, Radio buttons, Tick boxes, Dropdown (several) | `options`; `columns` 1–12 or `inline`; `search` (dropdown); `striped`; `empty_label`; places per choice (`max` on a choice); **1.1.0:** `other`, `other_label`, `other_text`, `none`, `none_label` (tick boxes, several-choice dropdowns), `select_all`, `select_all_label` (tick boxes), `shuffle` |
| `checkbox` | One tick box | |
| `imagechoice` | Picture choice | `choices`: 1–50 `{"value", "label", "image" (a path on this site), "alt"}`; `multiple`; `shuffle` (1.1.0) |
| `rating` | Stars | `max` 2–10 |
| `slider` | Slider | `min`, `max`, `step`, `show_left` |
| `ranking` | Put in order | `items`: 2–20 |
| `grid` | Grid | `rows`, `columns` (1–50 each), `cell`: radio, checkbox, text or select (`choices`); `shuffle` (rows, 1.1.0) |
| `name` | Name | `parts`: from title, first, middle, last, suffix |
| `address` | Address | `format`: us, intl, or an imported format; `part_labels` |
| `lookup` | Look up (type to search) | `options`, `min_chars` 1–5 |
| `user` | Person picker | `groups` (titles or ids), `exclude_self`. Signed-in forms only |
| `upload` | File upload | `accept` (narrows the admin's list; never programs, scripts, web pages or SVG), `max_mb`, `max_files` 1–20 |
| `signature` | Signature | `modes`: draw, type; `esign` (statement, disclosure, send_copy, retain_years 0–100, after_edit lock/void); not in repeaters |
| `consent` | Agreement | `terms` (HTML), `agree_label` |
| `calc` | Calculation | `formula` (`"{f_qty} * {f_price}"`, `age({f_born}, today())`), `decimals`, `thousands`, `prefix`/`suffix` (up to 20 characters), `named` (not shown; numbers only) |
| `hidden` | Hidden value | |
| `repeater` | Repeating group | `fields`, `min`/`max` 0–500; one level of nesting |
| `html`, `section`, `divider` | Text block, Section, Divider | section `style` box/rule; divider `space` none/small/medium/large |
| parts | Show parts by an answer | `parts_by` (the field whose answer picks the parts), `align_parts` |

Add-ons can add field types (`onSquidformFieldTypes`); a form using one shows "not available" while that add-on is off.

### Choices: `options`

Exactly one of:

- `static`: a list of texts or `{"value", "label"}` (with `max` places).
- `table`: `{"name", "value", "label", "where", "order"}`; the table must be on **Tables SquidForm May Read** (Options → Data Sources).
- `file`: `{"path"}` in `images/squidform/options`.
- `user_field`: a Joomla List, Radio or Checkboxes user field.
- `form` (1.0.3): `{"alias", "value", "label", "where": {"all": [{"field", "op", "value"}]}, "order": "f_name asc"}`; the other form must list those fields in `settings.shared_fields`.
- `addon` (1.0.3): a list an add-on offers, `"tidetable.categories"`.

`filter_by` makes a dropdown follow another field (cascading lists).

### Other, None of the above, Select all (1.1.0)

- `"other": true` adds an Other choice (value `_other`, always last) and a companion text field `{key}_other`, shown and required only while Other is picked. The key can be at most 58 characters, and no other field may be called `{key}_other`. Not in repeating groups.
- `"none": true` adds None of the above (value `_none`, before Other). It can't be picked with anything else (checked on the server) and answers a required question by itself.
- `"select_all": true` adds a Select all control (browser only, never sent).
- `_other` and `_none` are reserved while the flag is on: a static choice can't use them.

## HTML in text blocks, terms and Formatted text

Text blocks, consent terms, messages and Formatted text answers are cleaned on the server to an allow-list (`Engine\Html`); anything else is removed, never escaped into view.

- **Tags:** p, br, hr, div, span, blockquote, pre, code, strong, b, em, i, u, s, small, sub, sup, mark, h2–h6, ul, ol, li, dl, dt, dd, a, img, figure, figcaption, table, caption, thead, tbody, tfoot, tr, th, td.
- **Attributes:** class, title, lang, dir, href, target, rel, src, alt, width, height, loading, colspan, rowspan, scope, and `data-show-when` (show part of a text by a field's answer).
- Links and images can't use `javascript:`, `data:` or similar addresses. A Formatted text field can narrow the lists with `allowed_tags` and `allowed_attributes`.

**Hide what's typed** (`hide_input` on a text field) only shows dots on screen. The answer is stored like any other: it's not a password store, so don't ask for passwords.

## Conditions

Used in `show_if`, an action's `when`, approval steps and email routes. Nest up to 16 levels.

```json
{"all": [ {"field": "f_cost", "op": "gt", "value": 500}, {"not": {"field": "f_dept", "op": "eq", "value": "hr"}} ]}
```

- `{"field", "op", "value"}`; `op` is one of `eq`, `neq`, `in`, `nin`, `empty`, `filled`, `gt`, `gte`, `lt`, `lte`, `contains`, `ncontains`, `matches`. A field must be on this page or an earlier one; inside a repeating group, only fields of the same row.
- `{"all": [...]}`, `{"any": [...]}`, `{"not": {...}}`.
- `{"action": "a_save", "is": "success"|"fail"|"skipped"}`: only in an action's `when`.
- `{"user_group": "Managers"}` (or a list), `{"user_field": "department", "op", "value"}`, `{"session": "abcdefuser.employeetype", "op": "contains", "value": "…"}`: judged on the server.

## Actions

Each: `{"key", "type", "config", "when", "disabled"}`. They run in order; a failed action doesn't stop the send (it's logged in `administrator/logs/com_squidform.log.php`), and a later action can depend on it with an `action` condition. Each page's actions run in one database transaction; emails and other side effects happen only after it commits.

| Type | `config` |
|---|---|
| `save_data` | `target` (`submissions`), `status` |
| `email` | `to`, `cc`, `bcc`, `subject`, `body`, `format` (html/text), `from_email`, `from_name`, `reply_to`, `attach_pdf`, `attach_csv`, `routes` (up to 50 `{"when", "to", "cc"}`), `route_match` (first/all) |
| `confirm_email` | `to_field` (an Email field), `subject`, `body`, `from_name`, `reply_to`, `attach_pdf`, `attach_csv`. Submit only |
| `message` | `text`, `style`, `hide_form`, `stop` |
| `redirect` | `url`: this site or an allowed address; never `javascript:`, `data:`, `vbscript:`, `file:` |
| `read_data` | `table` (on the read allow-list), `columns` (1–50), `where`, `join` (up to 3), `order`, `limit` 1–500, `mode` one/all/count, `fill` (`{"field": "column"}`) |
| `run_php` | `handler` (a ticked starter or a file in the handler folder), `settings` (names and plain values) |

Add-ons can add action types (`onSquidformActionTypes`). Form-level lists `on_edit`, `on_approve`, `on_reject`, `on_return` run after a staff edit or an approval decision (email only; the last three need an `approval` block).

### Placeholders

`{data:key}`, `{data.label:key}`, `{data:_all}` (every answer as a table; `{AUTO_FIELDS}` means the same since 1.1.0), `{submission:ref|id|created|status|…}`, `{user:name|email|username|…}`, `{submitter:…}`, `{form:title|alias}`, `{site:name|url}`, `{setting:name}`, `{date:Y-m-d}`, `{url:name}`, `{session:path}`, `{handler:NAME.key}`, `{action:key.…}`, `{approval:…}`, `{js:name}`, `{var:…}`. The builder's Placeholders tab lists what a given form can use. Unknown placeholders become empty; Check before it goes live lists them. `{url:…}` and `{js:…}` come from the person filling it in: never use them to decide anything that matters.

## `approval`

`{"mode": "single", "approvers": [...]}` or `{"mode": "chain", "steps": [{"key", "title", "approvers": ["group:Supervisors", "user:sam", "field:f_manager"], "rule": "any"|"all", "when": condition}]}`, plus `allow_return`, `allow_withdraw`, `allow_self_approval`, `edit_while_pending`, `notify` (`{"submitter": true, "submitter_email": "f_email"}`). Not on anonymous forms.

## `viewer`

What the site viewer shows: `columns` (names or `{"name", "heading"}`; fields or `uid`, `id`, `created`, `modified`, `status`, `submitted_by`), `filters`, `sort` (`"created desc"`), `per_page` 5–100.

## `translations`

`{"es-ES": {"f.f_name.label": "Su nombre", "p.p1.title": "…"}}`. Field texts that can be translated: label, help, placeholder, prefix, suffix, terms, agree_label, choice labels and, since 1.1.0, other_label, other_text, none_label, select_all_label (these four can be translated even when the form leaves them at the language file's default). Missing translations show as written.

## Settings only in JSON

The builder covers almost everything. These exist only in JSON (standing rule: list them here):

- An address field's `part_labels`.
- `columns` from 4 to 12 on choice lists (the builder offers 1–3 and "in a row").
- `user_group` conditions as a list of groups.
- `translations` for the fun languages (en-XC, en-XF, en-XD).
- A message action's `stop` (the builder keeps the default).
