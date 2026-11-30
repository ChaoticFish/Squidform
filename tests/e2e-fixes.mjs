// 1.0.0 / 1.0.1 fixes, kept from coming back:
// - Consent terms and the "I agree" label can be translated (1.0.1).
// - The Chaotic look's paint splat doesn't sit on the last language tab (1.0.1),
//   at desktop and phone widths.
// Covered elsewhere: Look up a person can't choose who gets an email (e2e-fixes2);
// an upgrade over itself is checked with the real zip before each release (TESTING).
import * as L from './lib.mjs';
const { ok, step } = L;

await L.launch();
L.testDefaults();
const was = L.sql("SELECT params FROM jos_extensions WHERE element='com_squidform'");
L.params({ languages: ['en-GB', 'es-ES', 'fr-FR', 'de-DE', 'eo-XX'] });
const page = (fields) => [{ key: 'p1', title: 'One', fields, events: { load: [], submit: [{ key: 'a_save', type: 'save_data', config: { target: 'submissions' } }] } }];

await step('Consent terms and "I agree" can be translated', async () => {
  L.makeForm('t-consent', {
    schema: 1, settings: { success_message: 'ok', languages: ['en-GB', 'es-ES'] },
    translations: { 'es-ES': { 'f.f_ok.terms': '<p>Términos de prueba</p>', 'f.f_ok.agree_label': 'Estoy de acuerdo', 'f.f_ok.label': 'Condiciones' } },
    pages: page([{ key: 'f_ok', type: 'consent', label: 'Terms', terms: '<p>Test terms</p>', agree_label: 'I agree' }]),
  });
  const g = await L.site();
  await g.goto(L.formUrl('t-consent'));
  let t = await L.text(g, '#sf-t-consent');
  ok(t.includes('Test terms') && t.includes('I agree'), 'English as written');
  await Promise.all([g.waitForNavigation(), g.locator('#sf-t-consent [data-sf-lang="es-ES"]').click()]);
  t = await L.text(g, '#sf-t-consent');
  ok(t.includes('Términos de prueba') && t.includes('Estoy de acuerdo'), 'Spanish terms and "I agree" label');
  ok(await g.locator('#sf-t-consent .sf-agree-terms[aria-label*="Condiciones"]').count() === 1, 'the terms box is named with the translated label');
  await g.locator('#sf-t-consent input[type=checkbox]').check();
  ok(await L.submit(g), 'sent in Spanish');
  const s = L.latest('t-consent').data.f_ok;
  ok(s?.agreed === true && /^[0-9a-f]{64}$/.test(s?.terms_sha256 || ''), 'the agreement is kept with a fingerprint of the terms shown');
  L.deleteForms('t-consent');
});

await step('Chaotic splat clears the last language tab', async () => {
  L.makeForm('t-splat', {
    schema: 1, settings: { success_message: 'ok', look: 'chaotic', languages: ['en-GB', 'es-ES', 'fr-FR', 'de-DE', 'eo-XX'] },
    pages: page([{ key: 'f_name', type: 'text', label: 'Name' }]),
  });
  for (const [w, h, what] of [[1280, 900, 'desktop'], [375, 800, 'phone']]) {
    const g = await L.site();
    await g.setViewportSize({ width: w, height: h });
    await g.goto(L.formUrl('t-splat'));
    const r = await g.evaluate(() => {
      const f = document.querySelector('.squidform.sf-theme-chaotic');
      const tabs = [...document.querySelectorAll('nav.sf-langs a')];
      if (!f || !tabs.length) return null;
      const fr = f.getBoundingClientRect(); const cs = getComputedStyle(f, '::before');
      const px = (v) => parseFloat(v) || 0;
      const sp = { right: fr.right - px(cs.right), top: fr.top + px(cs.top), w: px(cs.width), h: px(cs.height) };
      sp.left = sp.right - sp.w; sp.bottom = sp.top + sp.h;
      const last = tabs[tabs.length - 1].getBoundingClientRect();
      const overlap = !(last.right <= sp.left || last.left >= sp.right || last.bottom <= sp.top || last.top >= sp.bottom);
      return { overlap, n: tabs.length };
    });
    ok(r && r.n >= 5 && !r.overlap, `${what}: the splat doesn't cover the last language tab${r ? ` (${r.n} tabs)` : ' (no tabs found)'}`);
  }
  L.deleteForms('t-splat');
});

L.sql(`UPDATE jos_extensions SET params='${L.esc(was)}' WHERE element='com_squidform'`);
await L.close();
L.finish();
