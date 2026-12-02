# SquidForm accessibility

Version 1.1.0. SquidForm is built to WCAG 2.1 AA, which is what Section 508 asks for. This covers the forms visitors fill in and every SquidForm admin screen, in the template's light and dark modes.

## What every form does

- **Labels:** every control has a real `<label for>`; groups of choices (radios, tick boxes, parts of a name or address) are a `<fieldset>` with a `<legend>`.
- **Required fields:** a visible marker plus `required` / `aria-required`.
- **Help and errors** are tied to their field with `aria-describedby`; a field with a problem has `aria-invalid="true"` and its message says what to fix.
- **Error summary:** after a send with problems, focus moves to a summary at the top that links to each field. After a good send, focus moves to the thank-you message.
- **Page titles (WCAG 2.4.2):** on a form with several pages, the browser tab says which step it's on ("Step 2 of 3: Contact details - Visitor request").
- **Works without JavaScript:** every answer is checked on the server. Things that only work with script are hidden without it (Select all, for example), never left there broken.
- **Choices (1.1.0):** choosing Other shows its box but doesn't move focus to it, so arrow keys in a radio group still move between choices; Tab goes to the box next. "None of the above" and Select all are ordinary tick boxes.
- **Grid layout:** fields side by side on a wide screen stack on a phone, with no sideways scrolling.
- **Motion:** the form and builder styles turn animation off for people who ask for reduced motion (`prefers-reduced-motion`).
- **Colour:** each look (Simple, Elegant, Chaotic, Civic, Friendly) passes axe's contrast check in light and dark mode; errors and required fields are marked in words or symbols as well as colour.

## What the form's author still decides

SquidForm can't fix what's written into a form. Authors should:

- Write labels that make sense on their own, not "Field 1", and put instructions in Help text, not placeholders.
- Give images in text blocks alt text; keep formatted text's headings in order.
- Give people enough time: "Save and finish later" helps on long forms.
- Check the form's own colours if they've added CSS.

## How it's tested

Every release, on Joomla 6 and Joomla 5.4 (see [TESTING.md](TESTING.md)):

- **axe** (WCAG 2.0/2.1 A and AA rules) on every site page SquidForm makes and every admin screen and state, in Atum's light and dark modes (`a11y.mjs`, `a11y-100.mjs`, `a11y-dark.mjs`). Serious and critical problems fail the release, and so does any contrast problem. The newer suites (choices, anonymity, invitations and others) run axe on their own pages too.
- **Keyboard:** a long form is filled in and sent with the keyboard alone, from the first field to Send, including radio groups, the error summary and Check your answers.
- **Looks:** each look in light and dark, at desktop and phone widths.

Not automated: a person using a screen reader (NVDA, JAWS or VoiceOver) and voice control. axe catches roughly a third to a half of problems (this is a common estimate, not a measurement of SquidForm), so new kinds of field should get a hand check with a screen reader before release.

## Reporting a problem

Treat an accessibility problem as a bug: say which page or screen, which browser and assistive technology, and what happened. The fix goes in the next release with a test so it doesn't come back.
