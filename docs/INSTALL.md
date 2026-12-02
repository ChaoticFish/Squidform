# Installing SquidForm

Version 1.1.0. The whole admin guide is [ADMIN-GUIDE.md](ADMIN-GUIDE.md).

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

## Turning off the update check on a closed network (the work site)

Joomla's updater reads the Chaotic Fish Design update site listed in the package. On a network that can't reach it:

1. **System → Update → Update Sites**.
2. Search "Chaotic", tick **Chaotic Fish Design**, press **Disable**.
3. Check it's still disabled after each upgrade (an install can switch it back on).

## Checking the package before installing

```
sha256sum pkg_squidform-1.1.0.zip      # compare with pkg_squidform-1.1.0.zip.sha256
```

After installing, `squidform-1.1.0-SHA256SUMS.txt` lists every installed file's SHA-256, so a reviewer can spot-check the site.
