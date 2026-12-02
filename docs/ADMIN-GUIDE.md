# SquidForm admin guide

For the Joomla site admin who installs SquidForm, sets it up and keeps it running. Version 1.1.0. Plain-language version with screenshots: *SquidForm Training: Site Admin & IT*. Security details: [SECURITY.md](SECURITY.md). Installing on a closed network: [INSTALL.md](INSTALL.md).

## Install and update

SquidForm installs like any Joomla extension: one package zip, through **System → Install → Extensions**.

| **Needs** | **Minimum**                                                               |
|-----------|---------------------------------------------------------------------------|
| Joomla    | 5.4 or 6.x                                                                |
| PHP       | 8.2 to 8.5 on Joomla 5.4; 8.3 or later on Joomla 6                        |
| Database  | MySQL 8.0+ or MariaDB 10.4+ (InnoDB, utf8mb4). PostgreSQL isn’t supported |
| Network   | None. SquidForm makes no outside connections and loads nothing from a CDN |

The installer checks these and stops with a clear message if anything is too old.

**Install:**

1.  Bring `pkg_squidform-1.1.0.zip` onto the network by your usual approved route.
2.  **System → Install → Extensions → Upload Package File**, and choose the zip.
3.  Check it: **Components → SquidForm → Forms** opens, and **System → Manage → Extensions** (search “squidform”) shows the package, component, two modules and plugin, all enabled.

| **Part**               | **What it does**                                                         |
|------------------------|--------------------------------------------------------------------------|
| `com_squidform`        | The component: builder, admin screens, forms and viewers on the site     |
| `mod_squidform`        | Shows a form in a module position                                        |
| `mod_squidform_viewer` | Shows a submissions list in a module position                            |
| `plg_system_squidform` | Turns `{squidform alias}` in articles into the form; switched on for you |

**The scanner add-on** (`plg_squidform_scannertools`) is a separate, optional zip. It adds the “ClamAV program” scan mode and an EICAR test button. Most servers don’t need it: the ClamAV daemon works without it. It’s kept separate because a test-virus string trips many organisations’ malware filters, so don’t bring it onto a network that scans for them.

**Updating.** On a site that can reach the internet, **System → Update → Extensions** offers new versions; press **Update**. Otherwise, install the newer zip over the old one. Back up first. Forms, versions and submissions are kept, and database changes run on their own.

**Updating to 1.1.0** (from 1.0.2 or earlier) adds three tables (see [SECURITY.md](SECURITY.md#what-squidform-stores-and-where)) and an **Invitations** item under Components → SquidForm. Nothing else changes until a form builder turns the new settings on. If Tide Table is installed, 1.1.0 is the version it needs.

**On a closed network**, switch off the update check, or Joomla keeps trying to reach the Chaotic Fish Design update site:

1.  **System → Update → Update Sites**.
2.  Search “Chaotic”, tick **Chaotic Fish Design** and press **Disable**.
3.  Check it’s still disabled after each upgrade.

Each release comes with `squidform-<version>-IT-review.md` and `squidform-<version>-SHA256SUMS.txt` for your security review (see [SECURITY.md](SECURITY.md)).

## First-day setup

SquidForm is locked down when it’s installed: only Super Users can read submissions, every allow-list is empty, and nothing reaches outside the site. Work through this list before anyone builds a real form.

- [ ] Open **Check this server** (Options → Uploads) and fix anything it marks.
- [ ] Test Joomla’s mail: **Global Configuration → Server → Send Test Mail**. Every SquidForm email goes through it.
- [ ] Give your groups their SquidForm permissions (see Permissions, below).
- [ ] Choose the **Default look** and the **Languages for visitors** (Options → Saving and PDFs).
- [ ] Set the **PDF paper size** (US Letter or A4) and how long to **Keep saved drafts** (30 days to start).
- [ ] If forms will take files: set the **Upload folder** outside the website, keep **Allowed file types** short, and set up virus scanning.
- [ ] If forms will read your own tables: add each one to **Tables SquidForm May Read** (Options → Data Sources). Leave **Tables SquidForm May Write** empty.
- [ ] If approvals are used: make one **SquidForm → Awaiting my approval** menu item, Access *Registered*. Approval emails link to it.
- [ ] If people should follow what they sent: make a **SquidForm → My submissions** menu item.
- [ ] On a closed network: disable the Chaotic Fish Design update site.
- [ ] Know where SquidForm writes down its problems: `administrator/logs/com_squidform.log.php` (always on since 1.1.0).

## Permissions

Set them for every form in **Components → SquidForm → Options → Permissions**, then change one form on its own **Permissions** tab when it needs different people (only HR may read the HR form, say). Anything left *Inherited* follows Options.

Out of the box, only Super Users can read other people’s submissions. **Registered** has **View Own** and **Edit Own**, so signed-in people can follow and fix what they sent. Managing forms and reading submissions are separate on purpose.

A starting recipe; make a Joomla user group for each role you use:

| **Role**                        | **Give them**                                             | **So they can**                                |
|---------------------------------|-----------------------------------------------------------|------------------------------------------------|
| Form builders                   | Access Administration Interface, Create, Edit, Edit State | Make and change forms (not read answers)       |
| Records staff                   | View, Export and Archive Submissions                      | Read, export and archive what’s sent           |
| Editors                         | View and Edit Submissions                                 | Correct submissions                            |
| Approvers                       | Approve Submissions                                       | Act on steps where they’re listed              |
| Everyone signed in (Registered) | View Own, Edit Own (already set)                          | Follow and fix what they sent                  |
| Very few                        | Permanently Delete                                        | Delete archived forms and submissions for good |
| Very few form builders          | Use e-signatures                                          | Add, change or remove an e-signature           |
| Developers only                 | Developer Tools                                           | See the action trail under forms               |

**Admin** on SquidForm (Configure ACL & Options) also opens **Data tables**, a read-only look at every form’s database tables, and each form’s Permissions tab.

**Approvers don’t need admin accounts.** They work from Awaiting my approval on the site. Approve Submissions alone allows nothing: a person can act only on a step that names them, their group, or someone they stand in for.

**Invitations** (Components → SquidForm → Invitations) need **Edit** on the form: deciding who may answer is part of setting a form up. Someone who can't edit a form doesn't see its list.

## Options

**Components → SquidForm → Options** (the cog in the toolbar) holds the site-wide settings. The defaults are the safe choice; change one only when a form needs it.




| **Tab**         | **Setting**                                 | **Start with**                                                     |
|-----------------|---------------------------------------------|--------------------------------------------------------------------|
| Security        | Honeypot Field                              | On                                                                 |
|                 | Minimum Fill Time                           | 3 seconds                                                          |
|                 | Maximum Form Age                            | 8 hours (longer for long forms)                                    |
|                 | Allow Recipients From Form Input            | **Off**, unless a form must email an address someone typed         |
|                 | Allow confirmation emails                   | On (off stops every form’s confirmation email)                     |
|                 | Allow External Redirects                    | **Off**                                                            |
|                 | Rate limiting                               | 5 submissions per person in 10 minutes                             |
|                 | Limit guests by IP address                  | On; off, or list your proxy, if the site is behind a reverse proxy |
|                 | Trusted proxies                             | Your reverse proxy’s addresses, if any                             |
| Data Sources    | Tables SquidForm May Read                   | Empty; add only the tables forms need                              |
|                 | Tables SquidForm May Write                  | **Empty**                                                          |
|                 | Session data forms may read                 | Empty; see Handlers, session data, languages and looks             |
|                 | Allow writing outside SquidForm data tables | **Off**                                                            |
|                 | Option Files Folder                         | `images/squidform/options`                                         |
| Saving and PDFs | Default look                                | Simple (your template’s own look)                                  |
|                 | Languages for visitors                      | All, or only the ones your site supports                           |
|                 | PDF paper size                              | US Letter or A4                                                    |
|                 | Keep saved drafts for                       | 30 days                                                            |
| Uploads         | Upload folder, file types, size, scanner    | See Check this server, uploads and virus scanning                  |
| Developers      | PHP handler folder                          | `administrator/squidform-handlers`                                 |
| Permissions     |                                             | See Permissions                                                    |

The **Developers** tab also has **Starter handlers** (none ticked at install) and **Folder Write a file may use** (empty at install). See Handlers, session data, languages and looks.

Things forms can never read or write, whatever these lists say: Joomla’s users, sessions and keys, other tables that hold secrets, and SquidForm’s own tables.

### Every option

Generated from `config.xml` and the language file.

### Security

| Option | What it does | Default |
|---|---|---|
| Honeypot Field | Adds a field people never see. Submissions that fill it in are refused. | Yes |
| Minimum Fill Time (seconds) | Submissions sent faster than this after the page loaded are refused. 0 turns the check off. | 3 |
| Maximum Form Age (hours) | A form page left open longer than this must be reloaded before it can be submitted. | 8 |
| Allow Recipients From Form Input | When off, Email actions refuse To/Cc/Bcc addresses that come from submitted data. Reply-To may always use submitted data. | No |
| Allow confirmation emails | Confirmation email actions send a copy to the address someone typed in the form. Anyone could type someone else's address, so it only ever goes to that one address, always from this site's own address, and within the form's rate limit. Turn this off to stop them on every form. | Yes |
| Allow External Redirects | When off, the Redirect action only sends people to pages on this site. | No |
| Submissions allowed | How many submissions of one form one person may send in the time below. Signed-in people are counted by account; guests by session and, if set below, IP address. Page posts (including ones with errors) are limited to 10 times this. 0 turns the default off; a form's own setting (settings.rate_limit) still applies. | 5 |
| In (minutes) | The time window, 1 to 1440 minutes. | 10 |
| Limit guests by IP address | Also count guests by IP address, so a new session doesn't start a new count. Switch this off if the site is behind a proxy that isn't listed under Trusted proxies: every guest would share the proxy's address and one limit. | Yes |
| Trusted proxies | Only if the site is behind a reverse proxy or load balancer: its IP addresses or ranges (for example 10.20.0.0/24), one per line. When a request comes from one of them, the visitor's address is taken from the header below. Leave empty if there is no proxy: then the header is never trusted, because anyone could send it. |  |
| Forwarded address header | The header your proxy sets with the visitor's address. | x-forwarded-for |
| Proof-of-work difficulty | The largest number a browser may have to try for SquidForm's own check. At 50,000 it takes about a second on an office PC (usually less). Higher is harder for bots and slower for people. | 50000 |

### Data Sources

| Option | What it does | Default |
|---|---|---|
| Tables SquidForm May Read | One table or database view per line, e.g. #__my_offices. Empty by default. Used by dropdown option sources and Read Data, and whatever a form reads, its visitors can see. Usually safe: #__categories and #__tags (titles), and your own tables. Think twice about #__content: it holds drafts, trashed and members-only articles, and Read Data doesn't apply access levels; a database view of only published, public articles is safer (see Check this server). Joomla tables holding passwords, sessions or keys can never be used. Another form's data tables (#__sfd_…) can be read only if you list them here. |  |
| Tables SquidForm May Write | One table per line. Used by Save Data with a custom table. Each form always writes to its own data table without being listed; another form's data table (#__sfd_…) must be listed here. |  |
| Session data forms may read | Names of values another script on this site puts in the Joomla session (for example abcdefuser), one per line. Forms can then use {session:abcdefuser.employeenumber} to fill fields and in emails, and show or hide parts with it. Nothing is read unless it's listed here. These values are trusted: they can choose email recipients. |  |
| Allow writing outside SquidForm data tables | Off (recommended): SquidForm only ever writes to SquidForm data tables (#__sfd_…). On: tables on the write list above that are not SquidForm data tables can be written too. | No |
| Option Files Folder | Folder (relative to the site root) holding .json, .csv and .txt option files. Files outside it are refused. | images/squidform/options |

### Saving and PDFs

| Option | What it does | Default |
|---|---|---|
| Default look | The look forms use unless their own Settings → Look says otherwise. Simple is your template's own Bootstrap look. | simple |
| Languages for visitors | The languages forms can offer visitors (each form picks from these in Settings → Languages). They cover SquidForm's own words: buttons, error messages, help. A form's own words come from its Translations tab. The first language is the page's (Joomla's), or English. The last three are just for fun and only show on forms that pick them. Nothing ticked: all of them. | en-GB,es-ES,fr-FR,de-DE,eo-XX,en-XC,en-XF,en-XD |
| PDF paper size | The page size of PDF copies and signed records. | letter |
| Keep saved drafts for (days) | Save and finish later: drafts, and their uploaded files, are deleted this many days after they were last saved (1–365). | 30 |

### Uploads

| Option | What it does | Default |
|---|---|---|
| Upload folder | Where uploaded files are kept. A full path outside the web site is safest (for example /var/lib/squidform-files); a relative path is inside the site's folder, protected by deny-all .htaccess and web.config files. Files are only ever downloaded through SquidForm, which checks who may see them. | squidform-files |
| Allowed file types | File extensions, separated by commas. Each file's content must match its extension. Programs, scripts, web pages and SVG are never accepted, whatever is listed here. | pdf,jpg,jpeg,png,gif,webp,txt,csv,doc,docx,xls,xlsx,ppt,pptx,odt,ods |
| Largest file (MB) | Per file. PHP's own limit (upload_max_filesize and post_max_size) applies too; Check this server shows it. | 10 |
| Store under random names | Yes: files are saved as a random name with no extension, so nothing about a file is in its name on disk and the server can't run it. People still see and download the original name. No: a cleaned-up original name (useful when someone browses the folder). | Yes |
| Scanner | ClamAV, if this server has it. Not sure? Use Check this server: it looks for ClamAV and tells you what to put here. | none |
| Daemon address | unix:///path/to/clamd.socket or tcp://127.0.0.1:3310. |  |
| Scanner program | Needs the optional SquidForm scanner add-on (plg_squidform_scannertools). The full path, for example /usr/bin/clamdscan. PHP must be allowed to run programs. clamscan works without a daemon but is slow (it loads its signatures for every file). |  |
| If the scanner can't be reached | Refuse the file (safest), or keep it marked “not scanned”. | reject |

### Developers

| Option | What it does | Default |
|---|---|---|
| Starter handlers | Ready-made handlers that come with SquidForm. Tick the ones form editors may use in a &quot;Run PHP handler&quot; action; none are on at install. Write a file writes to the server and Look up a person shows site users&apos; names and emails, so tick those only when a form needs them. |  |
| Folder Write a file may use | A full path outside the website that the web server can write to, such as /var/lib/squidform-exports. The Write a file starter writes only here, one file per form per month. Empty: it doesn&apos;t write. |  |
| PHP handler folder | Where your own PHP handlers are: one class per file, run by a form's &quot;Run PHP handler&quot; action. Relative to the site (administrator/squidform-handlers), or a full path. Only people who can put files on the server can add a handler; forms only pick one from a list. | administrator/squidform-handlers |


## Check this server, uploads and virus scanning

**Check this server** (the button at the top of Options → Uploads) looks at this server and says, in plain words, what’s fine and what to change: PHP’s upload limits, whether the upload folder can be reached from the web, whether ClamAV is there, which tables forms can read, and which PHP handlers are in the folder. Nothing leaves the server. Open it after installing and after any server change.




**Uploads.** Every File upload field follows the site’s rules in Options → Uploads:

| **Setting**                     | **Choose**                                                                                                                                                                                          |
|---------------------------------|-----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| Upload folder                   | A full path **outside** the website, such as `/var/lib/squidform-files`. The default, `squidform-files`, is inside the site and protected with deny-all files, which Apache obeys and nginx doesn’t |
| Allowed file types              | As few as your forms need. Programs, scripts, web pages and SVG are never accepted                                                                                                                  |
| Largest file                    | 10 MB to start. PHP’s own limits apply too; Check this server shows them                                                                                                                            |
| Store under random names        | Leave on. Files are stored under random names with no extension; people still see the real name                                                                                                     |
| Scanner                         | **ClamAV daemon** if the server has it                                                                                                                                                              |
| If the scanner can’t be reached | **Refuse the file** (safest) or keep it, marked *not scanned*                                                                                                                                       |

**Virus scanning.** Install ClamAV on the server (Debian/Ubuntu: `apt install clamav-daemon`; RHEL family: `dnf install clamd clamav-update`, then enable `clamd@scan`). Check this server finds it and shows the address to paste into **Daemon address**. On a closed network, ClamAV’s signatures must come from a local mirror or be copied in. With no ClamAV at all, leave scanning off and keep the file types narrow.

Only people who may see a submission can download its files, and every download is written to Activity.

## Handlers, session data, languages and looks

These are off, empty or set to safe defaults until you decide.

**Starter PHP handlers** (built in since 1.0.2). Eight ready-made handlers are part of SquidForm, updated with it and listed in its checksums. Each is **off** until you tick it in **Options → Developers → Starter handlers**; then form builders can pick it in a **Run PHP handler** action. Tick only what your forms need: Write a file writes to the server, and Look up a person tells whoever fills in a form a site user’s name and email.

| **Handler**      | **What it does**                                                                                 | **What you set up**                                                                                                                               |
|------------------|--------------------------------------------------------------------------------------------------|---------------------------------------------------------------------------------------------------------------------------------------------------|
| Next number      | Request numbers such as REQ-2026-0042, from a locked counter: never the same number twice        | Nothing                                                                                                                                           |
| Working days     | A due date that skips weekends and listed holidays                                               | Nothing                                                                                                                                           |
| Tidy text        | Proper Case names, lower-case emails, formatted US/Canada phone numbers                          | Nothing                                                                                                                                           |
| Blocked list     | Turns away an address, a domain or a pattern                                                     | Nothing                                                                                                                                           |
| Take turns       | The next active person in a user group                                                           | The group                                                                                                                                         |
| Write a file     | A CSV or JSON copy of each submission                                                            | **Folder Write a file may use** (Options → Developers): a full path outside the website the web server can write to. Empty means it doesn’t write |
| Look up a person | A site user by email, username or a user field (signed-in visitors, unless a form allows guests) | Nothing                                                                                                                                           |
| Session user     | Fills every field whose key matches a session value                                              | The session name in Session data forms may read (below)                                                                                           |

**Your own handlers** still go in the handler folder (`administrator/squidform-handlers`), one class per file; `TicketNumber-example.txt` there shows how. Nobody can add PHP from the builder, and PHP is never stored in the database. Updating from 1.0.1 removes the old `NAME-example.txt` starter copies when they’re unchanged; a copy someone renamed is listed in Check this server with what to do (usually: tick the built-in one and delete the file).

**Session data.** If another script on your site (a sign-on script, say) puts details about the person in the Joomla session, forms can read them once you list the top-level names in **Options → Data Sources → Session data forms may read**, one per line (for example `abcdefuser`). It’s empty at install, so nothing is read until you say, and Joomla’s own session values are never readable.

**Languages.** **Options → Saving and PDFs → Languages for visitors** chooses which languages forms may offer: English, Spanish, French, German and Esperanto, plus three fun ones (Swedish Chef, Feline, Canine). All are allowed at install; untick any you don’t want builders to use. Joomla doesn’t need these languages installed: SquidForm brings its own words.

**Looks.** **Options → Saving and PDFs → Default look** is used by forms that don’t pick one: Simple (your template’s look), Elegant, Chaotic, Civic or Friendly. The looks’ small CSS file is local and only loads on pages with a form that uses one.

## Backups, moving a site, logs and uninstalling

**Back up these together**, or a restore will be missing pieces:

| **What**                     | **Where**                                                                             | **Why**                                                                                              |
|------------------------------|---------------------------------------------------------------------------------------|------------------------------------------------------------------------------------------------------|
| The database                 | `#__squidform_*` tables, and each form’s `_sfd_` (live) and `_sfa_` (archived) tables | Forms, versions, submissions, approvals, activity                                                    |
| Uploaded files               | The upload folder (outside the website, if you followed the advice)                   | Site backups often skip folders outside the site                                                     |
| The site’s secret            | `$secret` in `configuration.php`                                                      | E-signature seals are made with it. If it changes, every signature shows as “doesn’t match its seal” |
| PHP handlers you switched on | `administrator/squidform-handlers`                                                    | Your renamed `.php` files                                                                            |
| Option files                 | `images/squidform/options`                                                            | Lists that dropdowns read                                                                            |

**Moving to a new server.** Copy all of the above, keep `$secret` the same, and set the **Upload folder** to the new path. Then open Check this server.

**Logs.** Since 1.1.0 SquidForm keeps its own log file, `administrator/logs/com_squidform.log.php`, whether or not Joomla's own logging is on. It's where an admin finds why something didn't happen: a failed action and its reason (a misconfigured starter handler, an email the server rejected), refused spam checks (the reason only, never what was typed), unreadable option sources, invitations that couldn't be sent, and a save tried again because the database was busy. Before 1.1.0 these went to a log nobody had switched on.

**Uninstalling** (**System → Manage → Extensions**, the SquidForm package, **Uninstall**) keeps every table. Installing again picks up where it left off. To remove the data for good, export what you need, back up, then drop the tables yourself.

**Common problems:**

| **Symptom**                                                   | **Fix**                                                                                                                                            |
|---------------------------------------------------------------|----------------------------------------------------------------------------------------------------------------------------------------------------|
| “Your submission could not be verified”                       | Sent too fast, page reused, or a password manager filled the hidden spam trap. Reload and try again; lower Minimum Fill Time if real people hit it |
| “Your session expired before the form was sent”               | Raise Session Lifetime in Global Configuration for long forms                                                                                      |
| “The form was saved, but its data table could not be updated” | Give the Joomla database account CREATE and ALTER rights, then save the form again                                                                 |
| Multi-page forms restart behind a load balancer               | Use the database session handler (Global Configuration → System)                                                                                   |
| A dropdown says “Options are not available”                   | The table isn’t on the read list, or the option file is missing; the log says which                                                                |

## Exporting submissions

What an export contains (the rules in `Engine\Exporter`):

- Values are the stored values (a choice's value, not its label), so an export stays the same when a label is reworded or translated.
- **CSV:** one line per repeating-group row; the submission's own columns repeat on each line. With two repeating groups picked, their rows sit side by side by row number (row 1 with row 1), so lines never multiply.
- **JSON:** one record per submission; repeating groups are arrays of objects.
- Only the picked columns are written. The IP address is never available in an export.
- CSV cells a spreadsheet would treat as a formula (starting with `=`, `+`, `-`, `@`) get a leading `'`.
- An "Other" box (1.1.0) is its own column, `{key}_other`, beside its question.
- Anonymous forms (1.1.0): **Submitted by** is "Anonymous"; a Hard form's dates are the day only (empty when the form keeps no date).
- Test submissions are left out.

Needs **View Submissions** and **Export Submissions** on the form; each export is in Activity.

## Anonymous forms and invitations (1.1.0)

Form builders turn these on per form; what an admin needs to know:

- **Anonymity** (Settings → Anonymity): Soft keeps who sent each answer in `#__squidform_identity`, for Super Users only (a box on the admin submission page); Hard keeps nothing. Approvals and e-signatures can't be used on either (an approver has to know whose request it is, and a signature exists to say who signed). Details: [SECURITY.md](SECURITY.md#anonymous-forms).
- **Invitations** (Components → SquidForm → Invitations) need **Edit** on the form. Invitation emails go through Joomla's mail settings; failures are in the log file.
- **Once per browser** is a cookie (`sf_sent_<form id>`, HttpOnly, SameSite=Lax, a year).
