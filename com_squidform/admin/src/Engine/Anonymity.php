<?php

/**
 * @package     SquidForm
 * @subpackage  com_squidform
 * @license     GNU General Public License version 2 or later
 */

namespace SquidForm\Component\SquidForm\Administrator\Engine;

use Joomla\CMS\Factory;
use Joomla\CMS\User\User;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

/**
 * Anonymity (1.1.0), per form, in "settings.anonymity":
 *
 * - "soft": who sent each answer (account and IP) is kept in its own table,
 *   #__squidform_identity, which only Super Users can see (for fixes such as
 *   resending an invitation). The submission itself, its files and its
 *   Activity carry no account or IP, so form managers, exports, the viewer
 *   and add-ons never see who said what.
 * - "hard": who sent it is never kept anywhere: no account, no IP, no
 *   "created" entry in Activity, and nobody's viewing of the answers is
 *   recorded either. The date an answer came in is kept only as finely as
 *   "settings.anonymous_dates" says: day, week (its Monday), month, or not
 *   at all (a fixed date).
 *
 * Both keep a "has answered" list (#__squidform_answered) for one response
 * per person: a keyed hash of the account (or invitation), never linked to an
 * answer and with no time.
 *
 * Approvals and e-signatures need to know who is asking or signing, so an
 * anonymous form can't use them; a Hard form can't send a confirmation email
 * (that would need the sender's address).
 *
 * A form can go from none to Soft or Hard, and from Soft to Hard, with the
 * answers already in it converted (after a typed confirmation); never back.
 */
final class Anonymity
{
    public const LEVELS = ['soft', 'hard'];

    public const DATES = ['day', 'week', 'month', 'none'];

    /** The date kept on a Hard form with "anonymous_dates": "none". */
    public const NO_DATE = '2000-01-01 00:00:00';

    /** @var array<int, string> form id => level */
    private static array $levels = [];

    /** '' (none), 'soft' or 'hard'. */
    public static function level(?Schema $schema): string
    {
        $l = $schema?->setting('anonymity');

        return \in_array($l, self::LEVELS, true) ? $l : '';
    }

    public static function dates(?Schema $schema): string
    {
        $d = $schema?->setting('anonymous_dates', 'day');

        return \in_array($d, self::DATES, true) ? $d : 'day';
    }

    /** The level of a form's published definition (cached for the request). */
    public static function levelOfForm(int $formId): string
    {
        if ($formId <= 0) {
            return '';
        }

        if (!isset(self::$levels[$formId])) {
            $db   = SubmissionStore::db();
            $json = (string) $db->setQuery(
                $db->createQuery()->select('v.schema_json')->from($db->quoteName('#__squidform_forms', 'f'))
                    ->join('INNER', $db->quoteName('#__squidform_form_versions', 'v'), 'v.id = f.current_version_id')
                    ->where('f.id = :id')->bind(':id', $formId, ParameterType::INTEGER)
            )->loadResult();
            $l    = json_decode($json, true)['settings']['anonymity'] ?? '';
            self::$levels[$formId] = \in_array($l, self::LEVELS, true) ? $l : '';
        }

        return self::$levels[$formId];
    }

    public static function forget(): void
    {
        self::$levels = [];
    }

    /** "soft"/"hard" from a raw definition, or ''. */
    public static function levelOf(array $def): string
    {
        $l = $def['settings']['anonymity'] ?? '';

        return \in_array($l, self::LEVELS, true) ? $l : '';
    }

    /**
     * What an anonymous form can't have (errors).
     *
     * @return list<string>
     */
    public static function problems(array $def): array
    {
        $level = self::levelOf($def);
        $out   = [];
        $name  = $level === 'hard' ? 'A Hard anonymous form' : 'An anonymous form';

        if (!empty($def['approval'])) {
            $out[] = $name . ' can’t have approvals (an approver would need to know who is asking). Remove the approval steps, or leave anonymity off.';
        }

        if (ESign::settingsPrint($def) !== '') {
            $out[] = $name . ' can’t use e-signatures (a signature says who signed). Turn the e-signature off on the signature field, or leave anonymity off.';
        }

        if ($level === 'hard') {
            foreach ((array) ($def['pages'] ?? []) as $pi => $page) {
                foreach ((array) ($page['events'] ?? []) as $list) {
                    foreach ((array) $list as $a) {
                        if (\is_array($a) && ($a['type'] ?? '') === 'confirm_email') {
                            $out[] = 'A Hard anonymous form can’t send a confirmation email (' . ($a['key'] ?? '?') . ' on page ' . ($pi + 1) . '): it would need the sender’s address. Remove it, or use Soft.';
                        }
                    }
                }
            }
        }

        return $out;
    }

    /**
     * What works on an anonymous form but gives away who someone is (warnings
     * for "Check before it goes live"): values filled from the account or the
     * session, the user picker, and actions using {user:}, {session:} or
     * {submitter:} (a confirmation email to the person is fine).
     *
     * @return list<array{key: string, text: string}>
     */
    public static function warnings(array $def): array
    {
        if (self::levelOf($def) === '') {
            return [];
        }

        $out  = [];
        $walk = static function (array $fields) use (&$walk, &$out): void {
            foreach ($fields as $f) {
                if (!\is_array($f)) {
                    continue;
                }

                $key = (string) ($f['key'] ?? '');
                $src = json_encode([$f['default'] ?? null, $f['prefill'] ?? null, $f['value'] ?? null]);

                if (($f['type'] ?? '') === 'user') {
                    $out[] = ['key' => $key, 'text' => '“' . ($f['label'] ?? $key) . '” picks a person: their name is kept with the answer.'];
                } elseif (preg_match('/\{(user|session|profile):/', (string) $src)) {
                    $out[] = ['key' => $key, 'text' => '“' . ($f['label'] ?? $key) . '” is filled from the person’s account or sign-on: what it fills is kept with the answer.'];
                }

                if (\is_array($f['fields'] ?? null)) {
                    $walk($f['fields']);
                }
            }
        };

        foreach ((array) ($def['pages'] ?? []) as $page) {
            $walk((array) ($page['fields'] ?? []));

            // Actions that would send or save who the person is (a staff email naming them, a saved value).
            foreach ((array) ($page['events'] ?? []) as $list) {
                foreach ((array) $list as $a) {
                    if (\is_array($a) && ($a['type'] ?? '') !== 'confirm_email' && preg_match('/\{(user|session|submitter):/', (string) json_encode($a['config'] ?? null))) {
                        $out[] = ['key' => (string) ($a['key'] ?? ''), 'text' => 'the action “' . ($a['key'] ?? '?') . '” uses {user:…}, {session:…} or {submitter:…}: what it sends or saves says who the person is.'];
                    }
                }
            }
        }

        return $out;
    }

    /** A date (SQL, UTC) kept only as finely as chosen: day, week (its Monday), month, or not at all. */
    public static function blur(string $sql, string $how): string
    {
        if ($how === 'none') {
            return self::NO_DATE;
        }

        $d = new \DateTimeImmutable($sql, new \DateTimeZone('UTC'));

        return match ($how) {
            'week'  => $d->modify('monday this week')->format('Y-m-d 00:00:00'),
            'month' => $d->format('Y-m-01 00:00:00'),
            default => $d->format('Y-m-d 00:00:00'),
        };
    }

    /**
     * A new submission of an anonymous form: takes who sent it off the row
     * (and blurs its dates on a Hard form). Returns who sent it, for Soft's
     * separate table, or null.
     *
     * @return array{user_id: int, ip: string, created: string}|null
     */
    public static function strip(Schema $schema, object $row): ?array
    {
        $level = self::level($schema);

        if ($level === '') {
            return null;
        }

        $who = ['user_id' => (int) $row->user_id, 'ip' => (string) $row->ip, 'created' => (string) $row->created];

        $row->user_id     = 0;
        $row->ip          = '';
        $row->modified_by = 0;
        $row->language    = $level === 'hard' ? '' : $row->language;

        if ($level === 'hard') {
            $row->created  = self::blur((string) $row->created, self::dates($schema));
            $row->modified = $row->created;

            return null;
        }

        return $who;
    }

    /** Soft: who sent a submission, in the locked table. */
    public static function keep(int $submissionId, int $formId, array $who): void
    {
        $row = (object) [
            'submission_id' => $submissionId,
            'form_id'       => $formId,
            'user_id'       => (int) $who['user_id'],
            'ip'            => substr((string) $who['ip'], 0, 45),
            'created'       => (string) $who['created'],
        ];

        SubmissionStore::db()->insertObject('#__squidform_identity', $row);
    }

    /** Files of an anonymous form's submission: no uploader, and (Hard) a blurred date. */
    public static function stripFiles(Schema $schema, int $submissionId): void
    {
        $level = self::level($schema);

        if ($level === '') {
            return;
        }

        $db = SubmissionStore::db();
        $q  = $db->createQuery()->update($db->quoteName('#__squidform_submission_files'))
            ->set($db->quoteName('created_by') . ' = 0')
            ->where($db->quoteName('submission_id') . ' = :s')->bind(':s', $submissionId, ParameterType::INTEGER);

        if ($level === 'hard') {
            $when = self::blur(Factory::getDate()->toSql(), self::dates($schema));
            $q->set($db->quoteName('created') . ' = ' . $db->quote($when));
        }

        $db->setQuery($q)->execute();
    }

    /** The key of a person in the "has answered" list: a keyed hash, so the list says nothing by itself. */
    private static function who(int $formId, string $person): string
    {
        $secret = (string) Factory::getApplication()->get('secret', '');

        return hash_hmac('sha256', $formId . '|' . $person, 'squidform-answered|' . $secret);
    }

    /** Count one answer for a person (an account "u:5", an invitation "t:…"). */
    public static function answered(int $formId, string $person): void
    {
        $db  = SubmissionStore::db();
        $key = self::who($formId, $person);
        $db->setQuery(
            'INSERT INTO ' . $db->quoteName('#__squidform_answered') . ' (form_id, who, answers) VALUES (' . $formId . ', ' . $db->quote($key) . ', 1)'
            . ' ON DUPLICATE KEY UPDATE answers = answers + 1'
        )->execute();
    }

    /** How many answers a person has sent to an anonymous form. */
    public static function answers(int $formId, string $person): int
    {
        $db  = SubmissionStore::db();
        $key = self::who($formId, $person);

        return (int) $db->setQuery(
            $db->createQuery()->select('answers')->from($db->quoteName('#__squidform_answered'))
                ->where('form_id = :f')->where('who = :w')
                ->bind(':f', $formId, ParameterType::INTEGER)->bind(':w', $key)
        )->loadResult();
    }

    /** Only Super Users see who sent an answer to a Soft form. */
    public static function maySeeWho(?User $user): bool
    {
        return $user !== null && $user->authorise('core.admin');
    }

    /** Soft: who sent a submission (for Super Users), or null. */
    public static function whoSent(int $submissionId, ?User $viewer): ?object
    {
        if (!self::maySeeWho($viewer)) {
            return null;
        }

        $db = SubmissionStore::db();

        return $db->setQuery(
            $db->createQuery()->select(['i.user_id', 'i.ip', 'i.created', 'u.name', 'u.username', 'u.email'])
                ->from($db->quoteName('#__squidform_identity', 'i'))
                ->join('LEFT', $db->quoteName('#__users', 'u'), 'u.id = i.user_id')
                ->where('i.submission_id = :s')->bind(':s', $submissionId, ParameterType::INTEGER)
        )->loadObject() ?: null;
    }

    /**
     * What Activity records for an anonymous form: who a respondent is never
     * goes in it, and on a Hard form neither does staff looking at answers
     * (nor when an answer was created). null = don't record it.
     */
    public static function auditUser(?int $submissionId, int $formId, int $userId, string $action): ?int
    {
        $level = self::levelOfForm($formId);

        if ($level === '' || $submissionId === null) {
            return $userId;
        }

        if ($action === 'create') {
            return $level === 'hard' ? null : 0;
        }

        if ($level === 'hard' && \in_array($action, ['view', 'file_download', 'checkin'], true)) {
            return null;
        }

        return $userId;
    }

    /**
     * A change of level: what it would do to the answers already there.
     * Returns null when the change is allowed without asking, a message key
     * when it's refused, or ['confirm' => word, 'count' => n] when the person
     * saving has to type the word first.
     *
     * @return array{refused?: string, confirm?: string, count?: int}|null
     */
    public static function change(int $formId, string $from, string $to): ?array
    {
        if ($from === $to || $formId <= 0) {
            return null;
        }

        $rank = ['' => 0, 'soft' => 1, 'hard' => 2];

        if ($rank[$to] < $rank[$from]) {
            return ['refused' => $from === 'hard' ? 'COM_SQUIDFORM_ANON_ERR_FROM_HARD' : 'COM_SQUIDFORM_ANON_ERR_FROM_SOFT'];
        }

        $db = SubmissionStore::db();
        $n  = (int) $db->setQuery(
            $db->createQuery()->select('COUNT(*)')->from($db->quoteName('#__squidform_submissions'))
                ->where('form_id = :f')->bind(':f', $formId, ParameterType::INTEGER)
        )->loadResult();

        return $n > 0 ? ['confirm' => strtoupper($to), 'count' => $n] : null;
    }

    /**
     * Converts a form's answers to a higher level (after the typed confirmation):
     * Soft moves who sent each one into the locked table; Hard removes it for
     * good (and the locked table's rows), blurs the dates, and takes the
     * creating and viewing entries out of Activity. Returns how many answers.
     */
    public static function convert(int $formId, string $from, string $to, string $dates, bool $ownTransaction = true): int
    {
        $db = SubmissionStore::db();
        $f  = $formId;
        $n  = (int) $db->setQuery($db->createQuery()->select('COUNT(*)')->from($db->quoteName('#__squidform_submissions'))->where('form_id = ' . $f))->loadResult();

        // Inside the caller's transaction when it has one (a second START TRANSACTION would commit it).
        if ($ownTransaction) {
            $db->transactionStart();
        }

        try {
            // Activity entries the sender made themselves (on any answer of this form) lose their name.
            $db->setQuery('UPDATE ' . $db->quoteName('#__squidform_audit') . ' a JOIN ' . $db->quoteName('#__squidform_submissions') . ' s ON s.id = a.submission_id'
                . " SET a.user_id = 0 WHERE s.form_id = $f AND s.user_id > 0 AND a.user_id = s.user_id")->execute();
            $db->setQuery('UPDATE ' . $db->quoteName('#__squidform_audit') . ' a JOIN ' . $db->quoteName('#__squidform_identity') . ' i ON i.submission_id = a.submission_id'
                . " SET a.user_id = 0 WHERE i.form_id = $f AND i.user_id > 0 AND a.user_id = i.user_id")->execute();

            // Who has answered so far goes into the "has answered" list (one response per person keeps working).
            if ($from === '') {
                $people = $db->setQuery('SELECT user_id, COUNT(*) AS n FROM ' . $db->quoteName('#__squidform_submissions') . " WHERE form_id = $f AND user_id > 0 AND is_test = 0 GROUP BY user_id")->loadObjectList();

                foreach ($people as $p) {
                    $key = self::who($formId, 'u:' . (int) $p->user_id);
                    $db->setQuery('INSERT INTO ' . $db->quoteName('#__squidform_answered') . " (form_id, who, answers) VALUES ($f, " . $db->quote($key) . ', ' . (int) $p->n . ')'
                        . ' ON DUPLICATE KEY UPDATE answers = GREATEST(answers, VALUES(answers))')->execute();
                }
            }

            if ($to === 'soft' && $from === '') {
                $db->setQuery(
                    'INSERT IGNORE INTO ' . $db->quoteName('#__squidform_identity') . ' (submission_id, form_id, user_id, ip, created)'
                    . ' SELECT id, form_id, user_id, ip, created FROM ' . $db->quoteName('#__squidform_submissions') . ' WHERE form_id = ' . $f
                )->execute();
                $db->setQuery('UPDATE ' . $db->quoteName('#__squidform_audit') . " SET user_id = 0 WHERE form_id = $f AND action = 'create'")->execute();
            }

            if ($to === 'hard') {
                $db->setQuery('DELETE FROM ' . $db->quoteName('#__squidform_identity') . ' WHERE form_id = ' . $f)->execute();
                $db->setQuery('DELETE FROM ' . $db->quoteName('#__squidform_audit') . " WHERE form_id = $f AND submission_id IS NOT NULL AND action IN ('create', 'view', 'file_download', 'checkin')")->execute();

                // Dates, one by one (the blur is done in PHP so it matches new answers exactly).
                $rows = $db->setQuery($db->createQuery()->select(['id', 'created'])->from($db->quoteName('#__squidform_submissions'))->where('form_id = ' . $f))->loadObjectList();

                foreach ($rows as $r) {
                    $when = $db->quote(self::blur((string) $r->created, $dates));
                    $db->setQuery('UPDATE ' . $db->quoteName('#__squidform_submissions') . " SET created = $when, modified = $when WHERE id = " . (int) $r->id)->execute();
                    $db->setQuery('UPDATE ' . $db->quoteName('#__squidform_submission_files') . " SET created = $when WHERE submission_id = " . (int) $r->id)->execute();
                }
            }

            $db->setQuery('UPDATE ' . $db->quoteName('#__squidform_submissions') . " SET user_id = 0, ip = '', modified_by = 0" . ($to === 'hard' ? ", language = ''" : '') . ' WHERE form_id = ' . $f)->execute();
            $db->setQuery('UPDATE ' . $db->quoteName('#__squidform_submission_files') . ' SET created_by = 0 WHERE form_id = ' . $f)->execute();

            if ($ownTransaction) {
                $db->transactionCommit();
            }
        } catch (\Throwable $e) {
            if ($ownTransaction) {
                $db->transactionRollback();
            }

            throw $e;
        }

        self::forget();

        return $n;
    }

    /** Who sent it, for lists, exports and PDFs: "Anonymous" on an anonymous form. */
    public static function submitter(int $formId, int $userId, ?string $name): string
    {
        if (self::levelOfForm($formId) !== '') {
            return \Joomla\CMS\Language\Text::_('COM_SQUIDFORM_ANON_NOBODY');
        }

        return $userId ? (string) ($name ?? '#' . $userId) : \Joomla\CMS\Language\Text::_('COM_SQUIDFORM_GUEST');
    }

    /** When it came in, for display: on a Hard form the date only (as kept, UTC), or "—" when not kept. */
    public static function when(int $formId, string $sql, string $format = 'DATE_FORMAT_LC5'): string
    {
        if (self::levelOfForm($formId) === 'hard') {
            return $sql === self::NO_DATE ? '—' : \Joomla\CMS\HTML\HTMLHelper::_('date', $sql, \Joomla\CMS\Language\Text::_('DATE_FORMAT_LC4'), 'UTC');
        }

        return \Joomla\CMS\HTML\HTMLHelper::_('date', $sql, \Joomla\CMS\Language\Text::_($format));
    }
}
