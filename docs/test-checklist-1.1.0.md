# SquidForm 1.1.0: hand-test checklist

1.1.0 is the first release since 1.0.2, so this covers 1.0.3 (add-on hooks) and the planned 1.0.4 fixes as well as what's new. Test on a site with 1.0.2 installed and some real forms and answers. Light and dark (Atum) where it says so.

Zip: `pkg_squidform-1.1.0.zip`; its SHA-256 is in `pkg_squidform-1.1.0.zip.sha256` beside it (and in the update XML).

## 1. Install over 1.0.2

- [ ] System → Install → Extensions, upload the zip: "SquidForm updated. Your forms and submissions are unchanged."
- [ ] Your forms, answers and settings are all still there.
- [ ] Components → SquidForm has a new **Invitations** menu item.
- [ ] Check this server (Options) shows nothing new in red.

## 2. Tide Table with 1.1.0 (the 1.0.3 add-on hooks)

- [ ] Install Tide Table 1.0.0 (`pkg_tidetable-1.0.0.zip`): it installs (it needs SquidForm 1.0.3 or later).
- [ ] Work through Tide Table's own checklist: add an event as an admin and as a visitor, approve the visitor's, see it in the module, Copy, archive.
- [ ] In the builder, the starters list shows Tide Table's events starter alongside the 13 built in.

## 3. Choices from another form (1.0.3)

- [ ] On a form with a list of names, builder → Settings → **Share as choices**: tick a field.
- [ ] On another form, a dropdown's Choices → **Another form**: pick that form and field. The dropdown lists the first form's answers.

## 4. The 1.0.4 fixes

- [ ] **`{AUTO_FIELDS}`**: your ChronoForms 7 form that sent `{AUTO_FIELDS}` as written now sends every answer, in the confirmation email too. A CF7 form imported fresh has it changed to `{data:_all}`.
- [ ] **Check before it goes live** (builder): put `{SOMETHING}` and `{data:nosuchfield}` in an email body. Both are listed; Save still works and repeats the warning.
- [ ] Site viewer with search-engine-friendly URLs **off**: the filters work.
- [ ] A form page's browser tab title is the form's own (each page of a multi-page form too).
- [ ] Builder → a choice field's Choices settings: no stray "null" anywhere.
- [ ] Dark mode: Delete and other red buttons are readable.
- [ ] Preview: click inside the preview, press Escape: it closes.

## 5. Found while testing (new in 1.1.0)

- [ ] **Log file**: make a starter fail (Working days with a holiday written as "next tuesday"), send the form. `administrator/logs/com_squidform.log.php` says which action failed and why.
- [ ] **Working days** refuses that holiday (the due date stays empty) instead of skipping it.
- [ ] **Tidy text** (Proper Case names): `mARY o'neil` becomes `Mary O'Neil`; `DeShawn McAllister` is left as typed.
- [ ] Optional, if you can get several people (or tabs) to send a Next number form at the same moment: everyone's goes through with different numbers. (Tested here with eight at once.)

## 6. Other, None of the above, Select all, random order

Make a test form with:
- [ ] Radio buttons with **Add an "Other" choice**: Other is last; picking it shows a box that must be filled in; picking another choice hides it and it isn't saved. In the answer and the export, the box is its own column ("…: other (please say)").
- [ ] Tick boxes with **Other**, **None of the above** and **Select all**: Select all ticks everything but None and Other and shows "mixed" when you untick one; None clears the others and ticking another clears None.
- [ ] A dropdown with Other: choosing it shows the box.
- [ ] **Choices in random order** on a list, and **Rows in random order** on a grid: two browsers (or a private window) get different orders; after an error the order stays the same. None and Other stay last. In the admin the order is as written.
- [ ] Page settings → **Sections on this page in random order**: the sections swap places; fields outside sections stay put.
- [ ] Translations tab (form with Spanish on): "Other", its box and "None of the above" can be translated; without a translation they show in Spanish from the language file.

## 7. Anonymity (Settings → Anonymity)

Soft:
- [ ] New form, Soft, signed in as an ordinary user, send an answer. In the admin it says **Anonymous** (Soft anonymous badge); as Super User, a separate box shows who sent it.
- [ ] Signed in as a Manager (not Super User): no name anywhere: submission page, list, export, PDF, the site viewer.
- [ ] With "Most per signed-in person" = 1, the same user can't send twice.
- [ ] Builder: try adding an approval step or an e-signature: Save refuses with the reason.
- [ ] Add a staff email "From {user:name}": Check before it goes live warns about it.

Hard:
- [ ] Form set to Hard, dates kept "The week": the answer shows the Monday of this week, no time; no "who sent it" box even for a Super User; Activity has no "created" entry for it, and opening it adds no "viewed" entry.
- [ ] Hard with a confirmation email: Save refuses.

Changing level on a form that already has answers:
- [ ] Off → Soft: Save stops and asks you to type **SOFT** (box under the version note). Type it, Save: "N answers are now Soft anonymous." Old answers say Anonymous; a Super User still sees who.
- [ ] Soft → Hard: type **HARD**: the Super User box is gone for the old answers too, and their dates are blurred.
- [ ] Hard → Soft or Off: refused, with the reason. The builder only offers Hard.

## 8. Invitations and once per browser

- [ ] Form → Settings → Who can answer → **By invitation only**. Opened without an invitation, it says it's by invitation.
- [ ] Components → SquidForm → **Invitations**, pick the form: paste a few addresses (one bad line), upload a small CSV, pick a user group, **Add people**: counts are right; the bad line is reported; duplicates are added once.
- [ ] **Send** → "To those not sent yet": the emails arrive with a link. The link opens the form; it sends; the same link a second time says it's by invitation; the list shows "Answered".
- [ ] **Send** → "Again, to everyone who hasn't answered": the people who answered aren't emailed; an older link stops working.
- [ ] Signed in as someone invited through a group: the form opens without the link, once.
- [ ] On a Hard anonymous form: "Answered" has no time, and "send again…" isn't offered.
- [ ] Someone without Edit permission on the form can't see its invitations.
- [ ] **Once per browser** on another form: after sending, that browser is told it has already answered; another browser can still answer.

## 9. On the work site (when you can)

- [ ] Install from the work computer (the zip has no scanner add-on and no test virus).
- [ ] Session data (`abcdefuser`) fills fields as in 0.15.0.
- [ ] Disable the "Chaotic Fish Design" update site there (INSTALL.md says how).

## 10. Everything still works

- [ ] Open, fill in and send one of each sample form.
- [ ] Export a form's answers to CSV; open the site viewer; open My submissions.
- [ ] The landing page's changelog gets the 1.1.0 entry (you).
