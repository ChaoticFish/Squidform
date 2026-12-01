// One response per person (1.1.0):
// - By invitation: people added from pasted addresses, a CSV file and user groups;
//   one-time links emailed (only their SHA-256 kept); sending again replaces the link;
//   the link works once; a signed-in invitee gets in without it; without one the form
//   says it's by invitation; on a Hard form "answered" has no time and no resend.
// - Once per browser: a second answer from the same browser is refused.
// - Only staff who can edit the form manage its invitations.
import * as L from './lib.mjs';
import fs from 'node:fs';
const { ok, step } = L;

await L.launch();
L.testDefaults();
const inv = L.ensureUser('sf_invited', ['Registered'], { name: 'Ivy Invited', email: 'ivy@example.test' });
L.ensureUser('sf_invmgr', ['Manager'], { name: 'No Edit' });
const save = { key: 'a_save', type: 'save_data', config: { target: 'submissions' } };
const form = (settings = {}) => ({ schema: 1, settings: { success_message: 'Thanks!', ...settings }, pages: [{ key: 'p1', title: 'One', fields: [{ key: 'f_say', type: 'text', label: 'Say' }], events: { load: [], submit: [save] } }] });
const rows = (alias) => JSON.parse(L.sql(`SELECT COALESCE(JSON_ARRAYAGG(JSON_OBJECT('email', email, 'user_id', user_id, 'used', used, 'used_at', used_at, 'sends', sends, 'hash', token_hash)), '[]') FROM jos_squidform_invitations WHERE form_id=${L.formId(alias)}`));
const linkFor = (mails, to) => { const m = mails.find((x) => String(x.to).includes(to)); return m ? (`${m.text || ''} ${m.html || ''}`.match(/https?:\/\/\S*sf_inv=[a-f0-9]+/) || [])[0] : undefined; };
const sendHere = async (g, values) => { await L.fill(g, values); return L.submit(g); };
const invScreen = async (a, alias) => { await a.goto(L.adminUrl(`view=invitations&form_id=${L.formId(alias)}`)); };

await step('Adding people', async () => {
  L.makeForm('t-inv', form({ invitations: true }));
  const a = await L.admin();
  await invScreen(a, 't-inv');
  await L.axe(a, 'Invitations screen (empty)', 'main');
  await a.fill('#sf-inv-addresses', 'Ann <ann@example.test>\nbob@example.test, extra\nnot an address\nANN@example.test');
  const csv = `/tmp/sf-inv-${process.pid}.csv`;
  fs.writeFileSync(csv, 'name,email\nCat,cat@example.test\nDog,dog@example.test\n');
  await a.setInputFiles('#sf-inv-file', csv);
  const reg = L.sql("SELECT id FROM jos_usergroups WHERE title='Registered'");
  await a.selectOption('#sf-inv-groups', [reg]);
  await Promise.all([a.waitForLoadState('load'), a.click('#sf-inv-add button[type=submit]')]);
  const msg = await L.text(a, '#system-message-container');
  const r = rows('t-inv');
  const emails = r.map((x) => x.email).sort();
  ok(['ann@example.test', 'bob@example.test', 'cat@example.test', 'dog@example.test', 'ivy@example.test'].every((e) => emails.includes(e)), `addresses, the CSV and the group are added (${emails.length})`);
  ok(emails.filter((e) => e === 'ann@example.test').length === 1, 'the same address twice is added once');
  ok(/not an address/.test(msg), 'a line without an address is reported');
  ok(r.find((x) => x.email === 'ivy@example.test').user_id === inv, 'a group member is tied to their account');
  ok(r.every((x) => x.hash === '' && x.sends === 0), 'nobody is sent anything yet');
});

await step('Sending, and the link', async () => {
  const a = await L.admin();
  await invScreen(a, 't-inv');
  L.clearMail();
  await a.fill('#sf-inv-subject', 'Please answer {form}');
  await Promise.all([a.waitForLoadState('load'), a.click('#sf-inv-send-btn')]);
  const mails = await L.waitMail(5);
  const link = linkFor(mails, 'bob@example.test');
  ok(link, 'each person gets a link');
  ok(mails.some((m) => /Please answer/.test(m.subject || '')), 'with the subject as written');
  const token = link.split('sf_inv=')[1];
  ok(rows('t-inv').some((x) => x.hash === L.sql(`SELECT SHA2('${token}', 256)`)) && !L.sql(`SELECT COUNT(*) FROM jos_squidform_invitations WHERE token_hash='${token}'`).startsWith('1'), 'only the code\'s SHA-256 is kept');
  await L.axe(a, 'Invitations screen (list)', 'main', ['#system-message-container']);
  // No invitation: the form says so.
  const g0 = await L.site();
  await g0.goto(L.formUrl('t-inv'));
  ok(/by invitation/.test(await L.text(g0, 'main, body')) && await g0.locator('#sf-t-inv input[name="sf[f_say]"]').count() === 0, 'without an invitation the form says it\'s by invitation');
  // The link works once.
  const g = await L.site();
  await g.goto(link.replace(/^https?:\/\/[^/]+/, L.BASE));
  ok(await sendHere(g, { f_say: 'Bob here' }) !== false, 'the link opens the form and it sends');
  ok(rows('t-inv').find((x) => x.email === 'bob@example.test').used === 1, 'Bob is marked answered');
  const g2 = await L.site();
  await g2.goto(link.replace(/^https?:\/\/[^/]+/, L.BASE));
  ok(/by invitation/.test(await L.text(g2, 'main, body')), 'the same link doesn\'t work twice');
  // Sending again replaces the link.
  const old = linkFor(mails, 'cat@example.test');
  await invScreen(a, 't-inv');
  L.clearMail();
  await a.check('#sf-inv-which-waiting');
  await Promise.all([a.waitForLoadState('load'), a.click('#sf-inv-send-btn')]);
  const again = await L.waitMail(4);
  ok(!again.some((m) => String(m.to).includes('bob@example.test')), 'sending again skips those who answered');
  const g3 = await L.site();
  await g3.goto(old.replace(/^https?:\/\/[^/]+/, L.BASE));
  ok(/by invitation/.test(await L.text(g3, 'main, body')), 'the old link stops working');
  // A signed-in invitee doesn't need the link.
  const gi = await L.site('sf_invited');
  await gi.goto(L.formUrl('t-inv'));
  ok(await sendHere(gi, { f_say: 'Ivy here' }) !== false, 'a signed-in invitee gets in without the link');
  await gi.goto(L.formUrl('t-inv'));
  ok(/by invitation/.test(await L.text(gi, 'main, body')), 'and only once');
  ok(/\d{4}/.test(String(rows('t-inv').find((x) => x.email === 'ivy@example.test').used_at)), 'not anonymous: when they answered is kept');
});

await step('Removing, and who may manage', async () => {
  const a = await L.admin();
  await invScreen(a, 't-inv');
  await a.locator('#sf-invitations tr', { hasText: 'dog@example.test' }).locator('input[type=checkbox]').check();
  a.once('dialog', (d) => d.accept());
  await Promise.all([a.waitForLoadState('load'), a.locator('joomla-toolbar-button button.button-delete, #toolbar-delete button').first().click()]);
  ok(!rows('t-inv').some((x) => x.email === 'dog@example.test'), 'a ticked person is removed');
  ok(L.sql(`SELECT COUNT(*) FROM jos_squidform_audit WHERE form_id=${L.formId('t-inv')} AND action IN ('invite_add','invite_send','invite_remove')`) >= 3, 'adding, sending and removing are in Activity');
  const m = await L.admin('sf_invmgr');
  await m.goto(L.adminUrl(`view=invitations&form_id=${L.formId('t-inv')}`));
  ok(!(await L.text(m, 'body')).includes('ann@example.test'), 'someone who can\'t edit the form doesn\'t see its list');
  L.deleteForms('t-inv');
});

await step('Hard anonymous and invitations', async () => {
  L.makeForm('t-inv-h', form({ invitations: true, anonymity: 'hard' }));
  const a = await L.admin();
  await invScreen(a, 't-inv-h');
  await a.fill('#sf-inv-addresses', 'hal@example.test');
  await Promise.all([a.waitForLoadState('load'), a.click('#sf-inv-add button[type=submit]')]);
  ok(await a.locator('#sf-inv-which-waiting').count() === 0 && /Hard anonymous/.test(await L.text(a, 'main')), 'no "send again to those who haven\'t answered"');
  L.clearMail();
  await Promise.all([a.waitForLoadState('load'), a.click('#sf-inv-send-btn')]);
  const link = linkFor(await L.waitMail(1), 'hal@example.test');
  const g = await L.site();
  await g.goto(link.replace(/^https?:\/\/[^/]+/, L.BASE));
  ok(await sendHere(g, { f_say: 'Hal' }) !== false, 'sent with the link');
  const r = rows('t-inv-h')[0];
  ok(r.used === 1 && r.used_at === null, 'answered, with no time');
  ok(Number(L.sql(`SELECT answers FROM jos_squidform_answered WHERE form_id=${L.formId('t-inv-h')}`)) === 1, 'counted in the "has answered" list');
  L.deleteForms('t-inv-h');
});

await step('Once per browser', async () => {
  L.makeForm('t-once', form({ once_per_browser: true, user_message: 'You already answered.' }));
  const g = await L.site();
  ok(await L.send(g, 't-once', { f_say: 'First' }) !== false, 'the first answer goes through');
  await g.goto(L.formUrl('t-once'));
  ok(/You already answered/.test(await L.text(g, 'main, body')), 'the same browser is told it already answered');
  const g2 = await L.site();
  ok(await L.send(g2, 't-once', { f_say: 'Other browser' }) !== false, 'another browser can answer');
  ok(/must be true or false/.test((() => { try { L.makeForm('t-once-bad', form({ once_per_browser: 'yes' })); return ''; } catch (e) { return String(e.stderr || e.message); } })()), 'the setting is checked');
  L.deleteForms('t-once');
});

await step('The builder', async () => {
  const a = await L.admin();
  await a.goto(L.adminUrl('task=form.add'));
  await a.waitForSelector('#sf-builder-root:not([hidden])');
  await a.getByRole('button', { name: 'Use this: Blank', exact: true }).click();
  await a.getByRole('button', { name: 'Settings', exact: true }).click();
  await a.getByRole('checkbox', { name: 'By invitation only' }).check();
  await a.getByRole('checkbox', { name: 'Once per browser' }).check();
  ok(await a.locator('[data-fid="st-invite_url"]').count() === 1, 'by invitation offers the page the link opens');
  await L.axe(a, 'Who can answer settings', '#sf-builder-root');
  await a.getByRole('button', { name: 'JSON', exact: true }).click();
  const st = JSON.parse(await a.locator('#jform_schema_json').inputValue()).settings;
  ok(st.invitations === true && st.once_per_browser === true, `the JSON has them (${JSON.stringify(st)})`);
});

await L.close();
L.finish();
