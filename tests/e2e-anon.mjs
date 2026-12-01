// Anonymity (1.1.0): Soft and Hard.
// - The definition check: what an anonymous form can't have.
// - Soft: no account or IP on the answer, its files or its Activity; who sent it is in
//   #__squidform_identity, shown to Super Users only; one per person still counts.
// - Hard: nothing kept, dates blurred as chosen, no "created" or "viewed" in Activity.
// - Raising the level on a form with answers needs the typed word, converts them,
//   and can't go back down.
// - The builder offers it, warns before converting, and doesn't offer lower levels.
import * as L from './lib.mjs';
const { ok, step } = L;

await L.launch();
L.testDefaults({ upload_types: 'pdf,png,txt', scan_mode: 'none' });
const uid = L.ensureUser('sf_anon1', ['Registered'], { name: 'Anna Nonymous' });
L.ensureUser('sf_anonmgr', ['Manager'], { name: 'Form Manager' });
const save = { key: 'a_save', type: 'save_data', config: { target: 'submissions' } };
const form = (settings = {}, submit = [save], fields = [{ key: 'f_say', type: 'textarea', label: 'Say it' }]) =>
  ({ schema: 1, settings: { success_message: 'ok', ...settings }, pages: [{ key: 'p1', title: 'One', fields, events: { load: [], submit } }] });
const checkDef = (def) => { try { L.makeForm('t-anon-bad', def); L.deleteForms('t-anon-bad'); return ''; } catch (e) { return String(e.stderr || e.message); } };
const row = (alias) => JSON.parse(L.sql(`SELECT JSON_OBJECT('id', s.id, 'user_id', s.user_id, 'ip', s.ip, 'created', s.created, 'modified_by', s.modified_by, 'language', s.language)
  FROM jos_squidform_submissions s JOIN jos_squidform_forms f ON f.id = s.form_id WHERE f.alias='${alias}' ORDER BY s.id DESC LIMIT 1`) || 'null');
const audit = (sid, action) => Number(L.sql(`SELECT COUNT(*) FROM jos_squidform_audit WHERE submission_id=${sid} AND action='${action}'`));
const today = L.sql("SELECT DATE_FORMAT(UTC_TIMESTAMP(), '%Y-%m-%d 00:00:00')");

await step('What an anonymous form can\'t have', async () => {
  ok(/approvals/.test(checkDef({ ...form({ anonymity: 'soft' }), approval: { mode: 'single', approvers: { groups: ['Manager'] } } })), 'approvals are refused');
  ok(/confirmation email/.test(checkDef(form({ anonymity: 'hard' }, [save, { key: 'a_conf', type: 'confirm_email', config: { to_field: 'f_mail' } }], [{ key: 'f_mail', type: 'email', label: 'Email' }]))), 'Hard refuses a confirmation email');
  ok(checkDef(form({ anonymity: 'soft' }, [save, { key: 'a_conf', type: 'confirm_email', config: { to_field: 'f_mail' } }], [{ key: 'f_mail', type: 'email', label: 'Email' }])) === '', 'Soft allows one (to the address typed)');
  ok(/anonymous_dates goes with/.test(checkDef(form({ anonymity: 'soft', anonymous_dates: 'week' }))), 'dates go with Hard only');
  ok(/"soft" or "hard"/.test(checkDef(form({ anonymity: 'very' }))), 'an unknown level is refused');
});

await step('Check before it goes live warns about what would name the person', async () => {
  const file = `/tmp/sf-anon-notes-${process.pid}.json`;
  const def = form({ anonymity: 'soft' }, [save, { key: 'a_staff', type: 'email', config: { to: 'staff@example.test', subject: 'From {user:name}', body: '{data:_all}' } }],
    [{ key: 'f_say', type: 'textarea', label: 'Say it' }, { key: 'f_me', type: 'text', label: 'Me', default: '{user:email}' }, { key: 'f_pick', type: 'user', label: 'Pick' }]);
  (await import('node:fs')).writeFileSync(file, JSON.stringify(def));
  const notes = JSON.parse(L.sf('notes', file)).map((n) => n.message).join(' | ');
  ok(/a_staff/.test(notes) && /“Me” is filled/.test(notes) && /“Pick” picks a person/.test(notes), `Soft too: the staff email, the prefill and the user picker (${notes.slice(0, 200)})`);
  (await import('node:fs')).writeFileSync(file, JSON.stringify(form({ anonymity: 'soft' }, [save, { key: 'a_conf', type: 'confirm_email', config: { to_field: 'f_mail' } }], [{ key: 'f_mail', type: 'email', label: 'Email' }])));
  ok(!/Anonymous form/.test(JSON.parse(L.sf('notes', file)).map((n) => n.message).join(' ')), 'a confirmation email to the person isn\'t flagged');
});

await step('Soft', async () => {
  L.makeForm('t-anon-s', form({ anonymity: 'soft', max_per_user: 1 }));
  const g = await L.site('sf_anon1');
  await L.send(g, 't-anon-s', { f_say: 'Soft words' });
  const r = row('t-anon-s');
  ok(r && r.user_id === 0 && r.ip === '' && r.modified_by === 0, `the answer keeps no account or IP (${JSON.stringify(r)})`);
  const who = L.sql(`SELECT CONCAT(user_id, '|', ip <> '') FROM jos_squidform_identity WHERE submission_id=${r.id}`);
  ok(who === `${uid}|1`, `who sent it is kept apart (${who})`);
  ok(Number(L.sql(`SELECT user_id FROM jos_squidform_audit WHERE submission_id=${r.id} AND action='create'`)) === 0, 'Activity\'s "created" entry carries no name');
  ok(L.latest('t-anon-s').user_id === 0, 'add-ons reading the answers see no account');
  await g.goto(L.formUrl('t-anon-s'));
  ok(/already/i.test(await L.text(g, 'main, body')), 'one per person still counts (from the "has answered" list)');
  const a = await L.admin();
  await a.goto(L.adminUrl(`view=submission&id=${r.id}`));
  let t = await L.text(a, 'main, body');
  ok(/Anonymous/.test(t) && /Soft anonymous/.test(t), 'the admin shows Anonymous');
  ok(/Who sent it \(Super Users only\)/.test(t) && t.includes('Anna Nonymous'), 'a Super User sees who sent it, in its own box');
  await L.axe(a, 'Soft answer in the admin', '.sf-details, .sf-anon-who');
  await a.goto(L.adminUrl(`view=submissions&filter[form_id]=${L.formId('t-anon-s')}`));
  const list = await L.text(a, 'main');
  ok(/Anonymous/.test(list) && !list.includes('Anna Nonymous'), 'the admin list says Anonymous');
  await a.goto(L.adminUrl(`view=export&export_form=${L.formId('t-anon-s')}`));
  const [dl] = await Promise.all([a.waitForEvent('download'), a.click('#sfx-download')]);
  const csv = (await import('node:fs')).readFileSync(await dl.path(), 'utf8');
  ok(/Anonymous/.test(csv) && !/Anna|sf_anon1/.test(csv), 'an export says Anonymous and names nobody');
  const m = await L.admin('sf_anonmgr');
  await m.goto(L.adminUrl(`view=submission&id=${r.id}`));
  t = await L.text(m, 'main, body');
  ok(!t.includes('Anna Nonymous') && !/Super Users only/.test(t), 'a Manager doesn\'t');
  L.deleteForms('t-anon-s');
});

await step('Hard', async () => {
  L.makeForm('t-anon-h', form({ anonymity: 'hard' }, [save], [{ key: 'f_say', type: 'textarea', label: 'Say it' }, { key: 'f_file', type: 'upload', label: 'File', accept: ['txt'] }]));
  const g = await L.site('sf_anon1');
  await g.goto(L.formUrl('t-anon-h'));
  await L.fill(g, { f_say: 'Hard words' });
  const f = `/tmp/sf-anon-${process.pid}.txt`;
  (await import('node:fs')).writeFileSync(f, 'hello');
  await g.setInputFiles('[name="sf[f_file][new][]"]', f);
  const sent = await L.submit(g);
  ok(sent, `sent${sent ? '' : ` (${(await L.text(g, '.sf-error-summary, main')).slice(0, 300)})`}`);
  const r = row('t-anon-h');
  ok(r.user_id === 0 && r.ip === '' && r.language === '', 'no account, IP or language');
  ok(r.created === today, `the date is kept as the day, no time (${r.created})`);
  ok(Number(L.sql(`SELECT COUNT(*) FROM jos_squidform_identity WHERE submission_id=${r.id}`)) === 0, 'nothing in the locked table either');
  ok(audit(r.id, 'create') === 0, 'no "created" entry in Activity');
  ok(L.sql(`SELECT CONCAT(created_by, '|', created) FROM jos_squidform_submission_files WHERE submission_id=${r.id}`) === `0|${today}`, 'its file has no uploader and the same blurred date');
  const a = await L.admin();
  await a.goto(L.adminUrl(`view=submission&id=${r.id}`));
  ok(audit(r.id, 'view') === 0, 'looking at it isn\'t recorded');
  ok(!/Super Users only/.test(await L.text(a, 'main, body')), 'no "who sent it" box, even for a Super User');
  await a.goto(L.adminUrl(`view=export&export_form=${L.formId('t-anon-h')}`));
  const [dl] = await Promise.all([a.waitForEvent('download'), a.click('#sfx-download')]);
  const csv = (await import('node:fs')).readFileSync(await dl.path(), 'utf8');
  ok(csv.includes(today.slice(0, 10)) && !new RegExp(`${today.slice(0, 10)}[ T]\\d`).test(csv), 'an export has the day, no time');
  L.saveForm('t-anon-h', form({ anonymity: 'hard', anonymous_dates: 'none' }));
  await L.send(await L.site(), 't-anon-h', { f_say: 'Undated' });
  ok(row('t-anon-h').created === '2000-01-01 00:00:00', 'with "not at all", every answer gets the same date');
  await a.goto(L.adminUrl(`view=submission&id=${row('t-anon-h').id}`));
  ok(/Submitted\s*—/.test(await L.text(a, '.sf-details')), 'and the admin shows no date');
  L.deleteForms('t-anon-h');
});

await step('Raising the level on a form with answers', async () => {
  L.makeForm('t-anon-c', form());
  for (const w of ['One', 'Two']) await L.send(await L.site('sf_anon1'), 't-anon-c', { f_say: w });
  const ids = L.sql(`SELECT GROUP_CONCAT(s.id) FROM jos_squidform_submissions s JOIN jos_squidform_forms f ON f.id=s.form_id WHERE f.alias='t-anon-c'`).split(',');
  let err = '';
  try { L.saveForm('t-anon-c', form({ anonymity: 'soft' })); } catch (e) { err = String(e.stderr || e.message); }
  ok(/already has 2 answers.*Type SOFT/.test(err), 'Soft needs the word typed first');
  ok(Number(L.sql(`SELECT COUNT(*) FROM jos_squidform_submissions WHERE id IN (${ids}) AND user_id=${uid}`)) === 2, 'nothing changed yet');
  L.saveForm('t-anon-c', form({ anonymity: 'soft' }), '', 'soft');
  ok(Number(L.sql(`SELECT COUNT(*) FROM jos_squidform_submissions WHERE id IN (${ids}) AND user_id=0 AND ip=''`)) === 2, 'typed: both answers lose the account and IP');
  ok(Number(L.sql(`SELECT COUNT(*) FROM jos_squidform_identity WHERE submission_id IN (${ids}) AND user_id=${uid}`)) === 2, 'who sent them is in the locked table');
  ok(Number(L.sql(`SELECT COUNT(*) FROM jos_squidform_audit WHERE submission_id IN (${ids}) AND user_id=${uid}`)) === 0, 'their own Activity entries lose the name');
  ok(Number(L.sql(`SELECT answers FROM jos_squidform_answered WHERE form_id=${L.formId('t-anon-c')}`)) === 2, 'the "has answered" list starts with them');
  ok(L.sql(`SELECT action FROM jos_squidform_audit WHERE form_id=${L.formId('t-anon-c')} AND submission_id IS NULL ORDER BY id DESC LIMIT 1`) === 'anonymity', 'the change is in Activity');
  L.saveForm('t-anon-c', form({ anonymity: 'hard', anonymous_dates: 'month' }), '', 'HARD');
  ok(Number(L.sql(`SELECT COUNT(*) FROM jos_squidform_identity WHERE submission_id IN (${ids})`)) === 0, 'Hard: the locked table\'s rows are gone');
  ok(L.sql(`SELECT GROUP_CONCAT(DISTINCT DATE_FORMAT(created, '%d %H:%i')) FROM jos_squidform_submissions WHERE id IN (${ids})`) === '01 00:00', 'and the dates are blurred to the month');
  try { L.saveForm('t-anon-c', form({ anonymity: 'soft' })); err = ''; } catch (e) { err = String(e.stderr || e.message); }
  ok(/can’t go back/.test(err), 'Hard can\'t go back to Soft');
  try { L.saveForm('t-anon-c', form()); err = ''; } catch (e) { err = String(e.stderr || e.message); }
  ok(/can’t go back/.test(err), 'or to none');
  L.deleteForms('t-anon-c');
});

await step('The builder', async () => {
  L.makeForm('t-anon-b', form());
  await L.send(await L.site(), 't-anon-b', { f_say: 'x' });
  const a = await L.admin();
  await a.goto(L.adminUrl(`task=form.edit&id=${L.formId('t-anon-b')}`));
  await a.waitForSelector('#sf-builder-root:not([hidden])');
  await a.getByRole('button', { name: 'Settings', exact: true }).click();
  const sel = a.locator('[data-fid="st-anonymity"]');
  await sel.selectOption('hard');
  ok(await a.locator('[data-fid="st-anon-dates"]').count() === 1, 'Hard offers how finely to keep dates');
  ok(/already has 1 answer.*type HARD/.test(await L.text(a, '#sf-builder-root')), 'it warns before converting');
  await L.axe(a, 'Anonymity settings', '#sf-builder-root');
  L.saveForm('t-anon-b', form({ anonymity: 'soft' }), '', 'SOFT');
  await a.goto(L.adminUrl(`task=form.edit&id=${L.formId('t-anon-b')}`));
  await a.waitForSelector('#sf-builder-root:not([hidden])');
  await a.getByRole('button', { name: 'Settings', exact: true }).click();
  const offered = await a.locator('[data-fid="st-anonymity"] option').evaluateAll((o) => o.map((x) => x.value));
  ok(offered.join() === 'soft,hard', `a Soft form isn't offered Off (${offered.join(', ')})`);
  L.deleteForms('t-anon-b');
});

await L.close();
L.finish();
