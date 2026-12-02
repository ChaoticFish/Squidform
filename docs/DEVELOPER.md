# SquidForm for developers

How to extend SquidForm without changing it: add-on plugins, PHP handlers and the submissions reader. Version 1.1.0. Handlers are in [ACTIONS.md](ACTIONS.md#php-handlers); the form JSON is in [SCHEMA.md](SCHEMA.md).

## Ground rules for add-ons

- An add-on is a Joomla plugin in the `squidform` group (`plg_squidform_<name>`), installed separately. SquidForm works without it, and a form that uses something an add-on provides shows "not available" while the add-on is off.
- Offline unless going online is the whole point of the add-on (then say so in its name). No server code stored in the database; don't widen the Read/Write allow-lists.
- Read answers through `Api\Submissions`, never the form tables directly (their names and columns are SquidForm's business).
- Section 508 / WCAG 2.1 AA, light and dark (Atum), tested with axe.
- Each add-on: its own zip with the version in the name, README, changelog, language strings, a test checklist, and the CFD update-server tag.
- SquidForm calls hooks defensively: whatever an add-on returns is checked, and anything broken is left out and logged (`administrator/logs/com_squidform.log.php`), so one bad add-on can't break a form.

## Hooks

All are Joomla events dispatched to plugins in the `squidform` group (and system plugins). Registry hooks hand you `$event['registry']`, an `ArrayObject` you add entries to by name: `$event['registry']['name'] = …`. A name already taken by SquidForm (or an earlier add-on) is ignored.

| Event | What it adds | Shape |
|---|---|---|
| `onSquidformFieldTypes` | Field types | `$event['registry']['mytype'] = new MyField()`, a class implementing `Field\FieldTypeInterface` |
| `onSquidformActionTypes` | Action types | `$event['registry']['mytype'] = new MyAction()`, implementing `Action\ActionInterface` |
| `onSquidformHandlers` | PHP handlers from a plugin | `$event['registry']['MyHandler'] = new MyHandler()`, implementing `Handler\HandlerInterface` (a file in the handler folder with the same name wins) |
| `onSquidformPlaceholders` | A placeholder namespace | `$event['registry']['weather'] = ['title' => 'Weather add-on', 'items' => ['today' => 'Today’s forecast'], 'value' => fn (string $name, array $ctx): ?string => …]` for `{weather:today}` (2–20 lowercase letters, not a built-in namespace). `$ctx` holds `form`, `user_id`, `data` and `submission_id`. Treated like typed input: it can't choose email recipients |
| `onSquidformOptionSources` | A choice list (1.0.3) | `$event['registry']['tidetable.categories'] = ['title' => 'Event categories', 'options' => fn (): array => [['value' => 'tour', 'label' => 'Night Sky Tours']]]`; used as `"options": {"addon": "tidetable.categories"}` |
| `onSquidformLanguages` | Visitor language packs (1.0.3) | `$event['registry']['it-IT'] = ['name' => 'Italian', 'own' => 'Italiano', 'html' => 'it', 'path' => JPATH_PLUGINS . '/squidform/mylangs/language']`; the folder holds `it-IT/com_squidform.ini` with the same keys as en-GB |
| `onSquidformStarters` | Builder starter forms (1.0.3) | `$event['registry']['tidetable-events'] = ['title' => 'Tide Table: Events', 'description' => 'One line.', 'json' => '{…definition…}']` |
| `onSquidformAddressFormats` | Address layouts (0.13.2) | `$event['registry']['mx'] = [...]`: a country's parts and order, data only (no code or HTML), checked before use; not `us` or `intl` |
| `onSquidformEditor` | Another editor for Formatted text (0.13.1) | Arguments `field`, `name`, `id`, `value`, `rows`; set `$event['result']['html']` to your editor's HTML. TinyMCE is used when nobody answers |
| `onSquidformPdfRenderer` | Another PDF writer | Add an object implementing `Pdf\PdfRendererInterface` to `$event['result']`; SquidForm's own writer is the default |
| `onSquidformSubmissionsLinks` | Toolbar buttons on a form's Submissions list | Arguments `form_id`, `links` (an ArrayObject): append `['url' => 'index.php?option=com_squidform&…', 'label' => '…']`; only `com_squidform` addresses are shown |
| `onSquidformScannerAddon` | An upload scanner | Implement `ScannerAddonInterface` (the Scanner Tools add-on does) |

`BuilderInfoInterface` lets a field or action type describe itself in the builder (name, settings, help).

### Which hook for which planned add-on

| Add-on | Hooks |
|---|---|
| Tide Table (events) | Reader, `onSquidformOptionSources`, `onSquidformStarters` |
| Sonar (surveys) | Reader, `onSquidformFieldTypes`, `onSquidformSubmissionsLinks` (results pages); anonymity and one-response-per-person are in SquidForm itself since 1.1.0 |
| Languages | `onSquidformLanguages` |
| Address formats | `onSquidformAddressFormats` |
| Quill editor | `onSquidformEditor` |
| Fancy PDFs (TCPDF) | `onSquidformPdfRenderer` |
| Connectors | `onSquidformActionTypes` (online captchas are Joomla captcha plugins) |
| Pecking Order link-up | Reader, `onSquidformOptionSources` |
| Payments | Not covered yet: needs its own "waiting for payment" status and a return page |

## Reading submissions: `Api\Submissions` (1.0.3)

```php
use SquidForm\Component\SquidForm\Administrator\Api\Submissions;

$form = Submissions::form('event-listings');   // by alias; null if there's no such form
$rows = $form->find([
    'where' => [['f_date', '>=', '2026-12-01']],
    'order' => [['f_date', 'asc']],
    'limit' => 50,
]);
```

- `find($q)`: query keys (all optional) `status` (a list; default the final statuses), `archived` (0 default, 1, or null for both), `test` (false leaves test submissions out), `where` (list of `[field key, op, value]`, op one of `= != < <= > >=`; not fields inside repeating groups), `order` (list of `[field key | "created" | "modified", "asc"|"desc"]`), `limit` 1–1000 (default 500), `offset`, `uids`. Returns `id`, `uid`, `status`, `archived`, `created`, `modified`, `user_id` and `data` (answers by key).
- `get($uid)`, `count($q)`, `fields()`, `schema()`, `id()`, `alias()`, `title()`, `archive($ids, $archive, $byUser)`.
- Keys are checked against the form's definition and values are bound, so a typo is an error, not an injection.
- **No permission checks:** it's for trusted server code. If you show results to people, check their permissions yourself (`Engine\Acl::can('squidform.view', $formId)`).
- **Anonymous forms (1.1.0):** `user_id` is 0 for Soft and Hard forms. Who sent an answer to a Soft form is not available through the reader.

## Other things worth knowing

- **Shortcode:** `{squidform alias}` in an article (the system plugin); `mod_squidform` shows a form in a module position; `mod_squidform_viewer` a submissions list.
- **Logging:** `Log::add($msg, Log::WARNING, 'squidform')` goes to `administrator/logs/com_squidform.log.php` (1.1.0).
- **Side effects:** use `$ctx->afterCommit[]` for anything that leaves the server, so it happens only after the answers are saved, and only once even when the save is retried after a deadlock (1.1.0).
- **Starter forms and samples** are plain definitions: anything they do, an add-on's starter can do.
