// 1.1.0 choice features:
// - "Other" with its own box ({key}_other): shown only while Other is picked, needed then,
//   stored, in {data:_all}, translatable; works on radios, tick boxes and dropdowns.
// - "None of the above" goes alone (browser and server), and answers a required question.
// - "Select all" ticks every own choice (not None or Other), shows "mixed", is never sent.
// - Random order ("shuffle"): the same for one visitor across errors, different between
//   visitors, None/Other stay last; grid rows too; staff screens keep the written order.
// - Schema: reserved values, wrong types, key clashes are refused with a plain message.
import * as L from './lib.mjs';
const { ok, step } = L;

await L.launch();
L.testDefaults();
const save = { key: 'a_save', type: 'save_data', config: { target: 'submissions' } };
const mail = { key: 'a_mail', type: 'email', config: { to: 'staff@example.test', subject: 'New', body: '{data:_all}' } };
const form = (fields, extra = {}) => ({ schema: 1, settings: { success_message: 'ok' }, ...extra, pages: [{ key: 'p1', title: 'One', fields, events: { load: [], submit: [save, mail] } }] });
const pets = ['cat|Cat', 'dog|Dog', 'fish|Fish', 'bird|Bird', 'newt|Newt', 'frog|Frog'].map((x) => ({ value: x.split('|')[0], label: x.split('|')[1] }));
const checkDef = (def) => { try { L.makeForm('t-bad', def); L.deleteForms('t-bad'); return ''; } catch (e) { return String(e.stderr || e.message); } };
const sel = (alias, key) => `#sf-${alias} [data-sf-key="${key}"]`;

await step('Other on radio buttons', async () => {
  L.makeForm('t-oth', form([{ key: 'f_pet', type: 'radios', label: 'Pet', options: { static: pets }, other: true, rules: { required: true } }]));
  const g = await L.site();
  await g.goto(L.formUrl('t-oth'));
  ok(await g.locator(`${sel('t-oth', 'f_pet')} input[value="_other"]`).count() === 1, 'an Other choice is added after the list');
  ok(!(await g.locator(`${sel('t-oth', 'f_pet_other')}`).isVisible()), 'its box is hidden until Other is picked');
  await g.locator(`${sel('t-oth', 'f_pet')} input[value="_other"]`).check();
  ok(await g.locator(`${sel('t-oth', 'f_pet_other')} input`).isVisible(), 'picking Other shows the box');
  const label = await L.text(g, `${sel('t-oth', 'f_pet_other')} label`);
  ok(/Pet: other \(please say\)/.test(label), `the box is labelled ("${label}")`);
  ok(!(await L.submit(g)), 'Other with an empty box isn\'t accepted');
  await g.fill(`${sel('t-oth', 'f_pet_other')} input`, 'Axolotl');
  L.clearMail();
  ok(await L.submit(g), 'sent with Other: Axolotl');
  const d = L.latest('t-oth').data;
  ok(d.f_pet === '_other' && d.f_pet_other === 'Axolotl', `stored as _other plus its own field (${JSON.stringify(d)})`);
  const m = (await L.waitMail(1)).find((x) => String(x.to).includes('staff@example.test'));
  const body = m ? `${m.text || ''} ${m.html || ''}` : '';
  ok(/Other/.test(body) && /Axolotl/.test(body), '{data:_all} shows "Other" and what was typed');
  // Picking a normal choice: the box's value isn't kept.
  const g2 = await L.site();
  await g2.goto(L.formUrl('t-oth'));
  await g2.locator(`${sel('t-oth', 'f_pet')} input[value="_other"]`).check();
  await g2.fill(`${sel('t-oth', 'f_pet_other')} input`, 'Ghost');
  await g2.locator(`${sel('t-oth', 'f_pet')} input[value="cat"]`).check();
  ok(await L.submit(g2), 'sent with Cat after typing in the box');
  ok(!L.latest('t-oth').data.f_pet_other, 'a hidden Other box isn\'t stored');
  L.deleteForms('t-oth');
});

await step('Other on a dropdown, tick boxes and None of the above', async () => {
  L.makeForm('t-oth2', form([
    { key: 'f_sel', type: 'select', label: 'Colour', options: { static: ['Red', 'Blue'] }, other: true, other_label: 'Something else' },
    { key: 'f_tk', type: 'checkboxes', label: 'Snacks', options: { static: ['Chips', 'Fruit', 'Nuts'] }, other: true, none: true, select_all: true, rules: { required: true } },
  ]));
  const g = await L.site();
  await g.goto(L.formUrl('t-oth2'));
  ok(await g.locator(`${sel('t-oth2', 'f_sel')} option[value="_other"]`).textContent() === 'Something else', 'its own label on a dropdown');
  await g.selectOption(`${sel('t-oth2', 'f_sel')} select`, '_other');
  ok(await g.locator(`${sel('t-oth2', 'f_sel_other')} input`).isVisible(), 'the dropdown\'s Other shows its box');
  const tk = sel('t-oth2', 'f_tk');
  const order = await g.locator(`${tk} input[type=checkbox]:not([data-sf-select-all])`).evaluateAll((a) => a.map((x) => x.value));
  ok(order.slice(-2).join() === '_none,_other', `None then Other come last (${order.join(', ')})`);
  const all = g.locator(`${tk} [data-sf-select-all]`);
  ok(await all.isVisible(), 'Select all is shown (the script is on)');
  await g.locator(`${tk} input[value="_other"]`).check();
  await L.axe(g, 'Other, None of the above and Select all', '#sf-t-oth2');
  await g.locator(`${tk} input[value="_other"]`).uncheck();
  await all.check();
  const ticked = await g.locator(`${tk} input[type=checkbox]:checked:not([data-sf-select-all])`).evaluateAll((a) => a.map((x) => x.value));
  ok(ticked.join() === 'Chips,Fruit,Nuts', `Select all ticks the choices, not None or Other (${ticked.join(', ')})`);
  await g.locator(`${tk} input[value="Fruit"]`).uncheck();
  ok(await all.evaluate((x) => x.indeterminate && !x.checked), 'unticking one leaves Select all "mixed"');
  await g.locator(`${tk} input[value="_none"]`).check();
  const after = await g.locator(`${tk} input[type=checkbox]:checked:not([data-sf-select-all])`).evaluateAll((a) => a.map((x) => x.value));
  ok(after.join() === '_none', `None of the above unticks the rest (${after.join(', ')})`);
  await g.locator(`${tk} input[value="Nuts"]`).check();
  ok(!(await g.locator(`${tk} input[value="_none"]`).isChecked()), 'ticking a choice unticks None');
  await g.locator(`${tk} input[value="_none"]`).check();
  await g.fill(`${sel('t-oth2', 'f_sel_other')} input`, 'Teal');
  ok(await L.submit(g), 'sent with None of the above');
  const d = L.latest('t-oth2').data;
  ok(JSON.stringify(d.f_tk) === '["_none"]' && d.f_sel === '_other' && d.f_sel_other === 'Teal', `stored (${JSON.stringify(d)})`);
  ok(!Object.keys(d).some((k) => /all/.test(k)), 'Select all itself isn\'t stored');
  // The server keeps None alone even if the browser is bypassed.
  const g3 = await L.site();
  await g3.goto(L.formUrl('t-oth2'));
  await g3.evaluate(() => document.querySelectorAll('[data-sf-key="f_tk"] input[value="_none"], [data-sf-key="f_tk"] input[value="Chips"]').forEach((i) => { i.checked = true; }));
  await L.rawNext(g3, 'send');
  ok(/can’t be picked with other choices/.test(await L.text(g3, '#sf-t-oth2')), 'None with another choice is refused by the server');
  L.deleteForms('t-oth2');
});

await step('Random order', async () => {
  L.makeForm('t-shuf', form([
    { key: 'f_r', type: 'radios', label: 'Pick', options: { static: pets }, shuffle: true, other: true, rules: { required: true } },
    { key: 'f_g', type: 'grid', label: 'Rate', rows: ['One', 'Two', 'Three', 'Four', 'Five', 'Six'], columns: ['Bad', 'Good'], shuffle: true },
    { key: 'f_must', type: 'text', label: 'Must', rules: { required: true } },
  ]));
  const orderOf = async (g) => g.locator(`${sel('t-shuf', 'f_r')} input`).evaluateAll((a) => a.map((x) => x.value).join());
  const rowsOf = async (g) => g.locator(`${sel('t-shuf', 'f_g')} tbody th`).evaluateAll((a) => a.map((x) => x.textContent).join());
  const g = await L.site();
  await g.goto(L.formUrl('t-shuf'));
  const o1 = await orderOf(g); const r1 = await rowsOf(g);
  ok(o1.endsWith('_other'), 'Other stays last');
  await g.locator(`${sel('t-shuf', 'f_r')} input[value="cat"]`).check();
  ok(!(await L.submit(g)), 'an error on the page');
  ok(await orderOf(g) === o1 && await rowsOf(g) === r1, 'the same order after the error');
  const seen = new Set([o1]); const rows = new Set([r1]);
  for (let i = 0; i < 6; i++) { const v = await L.site(); await v.goto(L.formUrl('t-shuf')); seen.add(await orderOf(v)); rows.add(await rowsOf(v)); }
  ok(seen.size > 1 && rows.size > 1, `different visitors get different orders (${seen.size} choice orders, ${rows.size} row orders in 7)`);
  await g.fill(`${sel('t-shuf', 'f_must')} input`, 'x');
  ok(await L.submit(g), 'sent');
  L.deleteForms('t-shuf');
});

await step('Sections in random order (random blocks)', async () => {
  const sec = (n) => ({ key: `s_${n}`, type: 'section', label: `Block ${n}`, fields: [{ key: `f_${n}`, type: 'text', label: `Q${n}` }] });
  L.makeForm('t-blocks', { schema: 1, settings: { success_message: 'ok' }, pages: [{ key: 'p1', title: 'One', shuffle_sections: true,
    fields: [{ key: 'f_top', type: 'text', label: 'Top', rules: { required: true } }, sec('a'), sec('b'), sec('c'), sec('d'), { key: 'f_end', type: 'text', label: 'End' }],
    events: { load: [], submit: [save] } }] });
  const orderOf = async (g) => g.locator('#sf-t-blocks [data-sf-key^="f_"] input').evaluateAll((a) => a.map((x) => x.name.replace(/^sf\[|\]$/g, '')).join());
  const g = await L.site();
  await g.goto(L.formUrl('t-blocks'));
  const o1 = await orderOf(g);
  ok(/^f_top,/.test(o1) && /,f_end$/.test(o1), `fields outside sections stay put (${o1})`);
  ok(!(await L.submit(g)), 'an error on the page');
  ok(await orderOf(g) === o1, 'the same order after the error');
  const seen = new Set([o1]);
  for (let i = 0; i < 6; i++) { const v = await L.site(); await v.goto(L.formUrl('t-blocks')); seen.add(await orderOf(v)); }
  ok(seen.size > 1, `different visitors get different orders (${seen.size} in 7)`);
  L.deleteForms('t-blocks');
});

await step('Translations and the definition check', async () => {
  L.params({ languages: ['en-GB', 'es-ES'] });
  L.makeForm('t-oth3', form([{ key: 'f_pet', type: 'checkboxes', label: 'Pet', options: { static: pets }, other: true, none: true }],
    { settings: { success_message: 'ok', languages: ['en-GB', 'es-ES'] }, translations: { 'es-ES': { 'f.f_pet.other_label': 'Otra mascota', 'f.f_pet.other_text': '¿Cuál?' } } }));
  const g = await L.site();
  await g.goto(L.formUrl('t-oth3'));
  await Promise.all([g.waitForNavigation(), g.locator('[data-sf-lang="es-ES"]').click()]);
  const t = await L.text(g, '#sf-t-oth3');
  ok(t.includes('Otra mascota') && t.includes('¿Cuál?') && t.includes('Ninguna de las anteriores'), 'Other, its box and None of the above in Spanish');
  L.deleteForms('t-oth3');
  const bad = checkDef;
  ok(/kept for the Other choice/.test(bad(form([{ key: 'f_x', type: 'radios', label: 'X', options: { static: ['_other', 'b'] }, other: true }]))), 'a choice called _other is refused when Other is on');
  ok(/key "f_x_other" is used more than once/.test(bad(form([{ key: 'f_x', type: 'radios', label: 'X', options: { static: ['a'] }, other: true }, { key: 'f_x_other', type: 'text', label: 'Y' }]))), 'a field already called {key}_other is refused');
  ok(/"none".*tick boxes/.test(bad(form([{ key: 'f_x', type: 'radios', label: 'X', options: { static: ['a'] }, none: true }]))), 'None of the above on radio buttons is refused');
  ok(/"shuffle" must be true or false/.test(bad(form([{ key: 'f_x', type: 'radios', label: 'X', options: { static: ['a'] }, shuffle: 'yes' }]))), 'shuffle must be true or false');
});

await step('The builder offers them', async () => {
  const a = await L.admin();
  const btn = (name) => a.getByRole('button', { name, exact: true });
  const panel = () => a.getByRole('region', { name: 'Settings for the selected item' });
  await a.goto(L.adminUrl('task=form.add'));
  await a.waitForSelector('#sf-builder-root:not([hidden])');
  await btn('Use this: Blank').click();
  await btn('Checkboxes').click();
  for (const name of ['Add an “Other” choice with its own box', 'Add “None of the above”', 'Add “Select all”', 'Choices in random order']) {
    await panel().getByRole('checkbox', { name }).check();
  }
  await panel().getByRole('textbox', { name: 'Name of the Other choice' }).fill('Something else');
  await btn('Radio buttons').click();
  ok(await panel().getByRole('checkbox', { name: 'Add “None of the above”' }).count() === 0 && await panel().getByRole('checkbox', { name: 'Add “Select all”' }).count() === 0,
    'radio buttons don\'t offer None of the above or Select all');
  await btn('JSON').click();
  const f = JSON.parse(await a.locator('#jform_schema_json').inputValue()).pages[0].fields[0];
  ok(f.other === true && f.none === true && f.select_all === true && f.shuffle === true && f.other_label === 'Something else', `the JSON has them (${JSON.stringify(f)})`);
  const body = await L.text(a, '#sf-builder-root');
  ok(!/\bnull\b|undefined/.test(body), 'no stray null or undefined in the settings');
});

await L.close();
L.finish();
