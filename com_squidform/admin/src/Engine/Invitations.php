<?php

/**
 * @package     SquidForm
 * @subpackage  com_squidform
 * @license     GNU General Public License version 2 or later
 */

namespace SquidForm\Component\SquidForm\Administrator\Engine;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Mail\MailerFactoryInterface;
use Joomla\CMS\Mail\MailHelper;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\User\User;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

/**
 * Invitations (1.1.0): a form with "settings.invitations" can only be filled
 * in by someone invited, once each. The list comes from pasted or uploaded
 * email addresses and from Joomla user groups (Forms → Invitations). Each
 * invitation is emailed a link with a one-time code (only its SHA-256 is
 * kept); sending again makes a new code. A signed-in person with an
 * invitation for their account or address doesn't need the link.
 *
 * On a Hard anonymous form an invitation only records "answered" (no time),
 * and the "send again to those who haven't answered" step isn't offered.
 */
final class Invitations
{
    private const SESSION = 'squidform.invite.';

    /** Most people one Add takes. */
    public const MOST = 5000;

    public static function on(?Schema $schema): bool
    {
        return (bool) $schema?->setting('invitations', false);
    }

    private static function db(): \Joomla\Database\DatabaseInterface
    {
        return SubmissionStore::db();
    }

    /**
     * Adds people: addresses found in $text (one per line, or separated by
     * commas or semicolons; a CSV's first address on each line), and every
     * active user in $groups. Someone already on the list is skipped.
     *
     * @param list<int> $groups
     * @return array{added: int, skipped: int, bad: list<string>}
     */
    public static function add(int $formId, string $text, array $groups, User $by): array
    {
        $want = [];
        $bad  = [];

        foreach (preg_split('/\R/', $text) ?: [] as $line) {
            $line = trim($line);

            if ($line === '') {
                continue;
            }

            $found = false;

            foreach (preg_split('/[,;\t]+/', $line) ?: [] as $cell) {
                $cell = trim($cell, " \"'<>");

                if (MailHelper::isEmailAddress($cell)) {
                    $want[mb_strtolower($cell)] = 0;
                    $found = true;
                    break;
                }
            }

            if (!$found && \count($bad) < 20 && !preg_match('/e-?mail/i', $line)) {
                $bad[] = mb_substr($line, 0, 80);
            }
        }

        $db     = self::db();
        $groups = array_values(array_filter(array_map('intval', $groups)));

        if ($groups) {
            $rows = $db->setQuery(
                $db->createQuery()->select(['u.id', 'u.email'])->from($db->quoteName('#__users', 'u'))
                    ->join('INNER', $db->quoteName('#__user_usergroup_map', 'm'), 'm.user_id = u.id')
                    ->whereIn('m.group_id', $groups)->where('u.block = 0')
            )->loadObjectList();

            foreach ($rows as $r) {
                if (MailHelper::isEmailAddress((string) $r->email)) {
                    $want[mb_strtolower((string) $r->email)] = (int) $r->id;
                }
            }
        }

        $want  = \array_slice($want, 0, self::MOST, true);
        $have  = array_flip($db->setQuery(
            $db->createQuery()->select('email')->from($db->quoteName('#__squidform_invitations'))->where('form_id = :f')->bind(':f', $formId, ParameterType::INTEGER)
        )->loadColumn());
        $added = 0;
        $now   = Factory::getDate()->toSql();

        foreach ($want as $email => $userId) {
            if (isset($have[$email])) {
                continue;
            }

            if (!$userId) {
                $userId = (int) $db->setQuery(
                    $db->createQuery()->select('id')->from($db->quoteName('#__users'))->where('LOWER(email) = :e')->bind(':e', $email)
                )->loadResult();
            }

            $row = (object) ['form_id' => $formId, 'email' => $email, 'user_id' => $userId, 'token_hash' => '', 'used' => 0, 'sends' => 0, 'created' => $now, 'created_by' => (int) $by->id];
            $db->insertObject('#__squidform_invitations', $row);
            $added++;
        }

        if ($added) {
            Audit::log(null, $formId, (int) $by->id, 'invite_add', ['count' => $added]);
        }

        return ['added' => $added, 'skipped' => \count($want) - $added, 'bad' => $bad];
    }

    /** @return list<object> a form's invitations, with the account's name where there is one */
    public static function listFor(int $formId): array
    {
        $db = self::db();

        return $db->setQuery(
            $db->createQuery()->select(['i.*', $db->quoteName('u.name', 'user_name')])
                ->from($db->quoteName('#__squidform_invitations', 'i'))
                ->join('LEFT', $db->quoteName('#__users', 'u'), 'u.id = i.user_id')
                ->where('i.form_id = :f')->bind(':f', $formId, ParameterType::INTEGER)
                ->order('i.email')
        )->loadObjectList();
    }

    /**
     * Emails invitations, each with a new one-time link. $which: "new" (never
     * sent), "waiting" (not answered yet; not on Hard forms) or the ticked ids.
     *
     * @param list<int> $ids
     * @return array{sent: int, failed: int}
     */
    public static function send(int $formId, string $which, array $ids, string $subject, string $body, User $by): array
    {
        $db   = self::db();
        $form = FormRepository::load($formId, null, false);
        $hard = Anonymity::levelOfForm($formId) === 'hard';
        $q    = $db->createQuery()->select('*')->from($db->quoteName('#__squidform_invitations'))
            ->where('form_id = :f')->bind(':f', $formId, ParameterType::INTEGER)->where('used = 0');

        if ($which === 'new') {
            $q->where('sends = 0');
        } elseif ($which === 'waiting' && !$hard) {
            // every invitation not answered yet
        } else {
            $ids = array_values(array_filter(array_map('intval', $ids)));

            if (!$ids) {
                return ['sent' => 0, 'failed' => 0];
            }

            $q->whereIn('id', $ids);
        }

        $app     = Factory::getApplication();
        $title   = (string) ($form['form']['title'] ?? '');
        $subject = trim($subject) !== '' ? mb_substr($subject, 0, 200) : Text::sprintf('COM_SQUIDFORM_INVITE_MAIL_SUBJECT', $title);
        $body    = trim($body) !== '' ? mb_substr($body, 0, 10000) : str_replace('\\n', "\n", Text::_('COM_SQUIDFORM_INVITE_MAIL_BODY'));
        $body    = str_replace("\r\n", "\n", $body);

        if (!str_contains($body, '{link}')) {
            $body .= "\n\n{link}";
        }

        $sent   = 0;
        $failed = 0;

        foreach ($db->setQuery($q)->loadObjectList() as $r) {
            $token = bin2hex(random_bytes(24));
            $link  = self::link($form, $token);
            $text  = strtr($body, ['{link}' => $link, '{form}' => $title, '{site}' => (string) $app->get('sitename'), '{email}' => (string) $r->email]);

            try {
                $mailer = Factory::getContainer()->get(MailerFactoryInterface::class)->createMailer();
                $mailer->setSender((string) $app->get('mailfrom'), (string) $app->get('fromname'));
                $mailer->addRecipient((string) $r->email);
                $mailer->setSubject(strtr($subject, ['{form}' => $title, '{site}' => (string) $app->get('sitename')]));
                $mailer->setBody($text);
                $mailer->isHtml(false);
                $mailer->send();
            } catch (\Throwable $e) {
                Log::add('SquidForm invitation to ' . $r->email . ' for "' . $title . '" failed: ' . $e->getMessage(), Log::WARNING, 'squidform');
                $failed++;
                continue;
            }

            // Only the code's SHA-256 is kept; the link sent before stops working.
            $hash = hash('sha256', $token);
            $now  = Factory::getDate()->toSql();
            $id   = (int) $r->id;
            $db->setQuery($db->createQuery()->update($db->quoteName('#__squidform_invitations'))
                ->set('token_hash = :h')->set('sent_at = :t')->set('sends = sends + 1')
                ->where('id = :id')->bind(':h', $hash)->bind(':t', $now)->bind(':id', $id, ParameterType::INTEGER))->execute();
            $sent++;
        }

        if ($sent || $failed) {
            Audit::log(null, $formId, (int) $by->id, 'invite_send', ['count' => $sent, 'failed' => $failed]);
        }

        return ['sent' => $sent, 'failed' => $failed];
    }

    /** The link in an invitation: the form's own page, or the page set in the form's settings. */
    private static function link(?array $form, string $token): string
    {
        $alias = (string) ($form['form']['alias'] ?? '');
        $page  = $form ? trim((string) $form['schema']->setting('invite_url', '')) : '';

        if ($page !== '' && Url::isInternal($page)) {
            $base = str_starts_with($page, 'http') ? $page : rtrim(Uri::root(), '/') . '/' . ltrim($page, '/');
        } else {
            $base = rtrim(Uri::root(), '/') . '/index.php?option=com_squidform&view=form&form=' . rawurlencode($alias);
        }

        return $base . (str_contains($base, '?') ? '&' : '?') . 'sf_inv=' . $token;
    }

    /**
     * The invitation of the person in front of the form: from the link's code
     * (then remembered for the visit), or a signed-in person's own one. null
     * when they have none that's still open.
     */
    public static function current(int $formId, ?User $user = null): ?int
    {
        $app     = Factory::getApplication();
        $session = $app->getSession();
        $db      = self::db();
        $token   = (string) $app->getInput()->get->getAlnum('sf_inv', '');

        if ($token !== '') {
            $hash = hash('sha256', $token);
            $id   = (int) $db->setQuery($db->createQuery()->select('id')->from($db->quoteName('#__squidform_invitations'))
                ->where('form_id = :f')->where('token_hash = :h')->where('used = 0')
                ->bind(':f', $formId, ParameterType::INTEGER)->bind(':h', $hash))->loadResult();

            if ($id) {
                $session->set(self::SESSION . $formId, $id);

                return $id;
            }
        }

        $id = (int) $session->get(self::SESSION . $formId, 0);

        if ($id && (int) $db->setQuery($db->createQuery()->select('COUNT(*)')->from($db->quoteName('#__squidform_invitations'))
            ->where('id = :id')->where('used = 0')->bind(':id', $id, ParameterType::INTEGER))->loadResult()) {
            return $id;
        }

        $user ??= $app->getIdentity();

        if ($user && (int) $user->id > 0) {
            $uid   = (int) $user->id;
            $email = mb_strtolower((string) $user->email);
            $id    = (int) $db->setQuery($db->createQuery()->select('id')->from($db->quoteName('#__squidform_invitations'))
                ->where('form_id = :f')->where('used = 0')->where('(user_id = :u OR email = :e)')
                ->bind(':f', $formId, ParameterType::INTEGER)->bind(':u', $uid, ParameterType::INTEGER)->bind(':e', $email))->loadResult();

            return $id ?: null;
        }

        return null;
    }

    /**
     * Marks an invitation answered, inside the save's transaction. False when
     * someone else got there first (the save then stops).
     */
    public static function use(int $formId, int $id): bool
    {
        $db   = self::db();
        $hard = Anonymity::levelOfForm($formId) === 'hard';
        $q    = $db->createQuery()->update($db->quoteName('#__squidform_invitations'))->set('used = 1')
            ->set($hard ? 'used_at = NULL' : 'used_at = ' . $db->quote(Factory::getDate()->toSql()))
            ->where('id = :id')->where('form_id = :f')->where('used = 0')
            ->bind(':id', $id, ParameterType::INTEGER)->bind(':f', $formId, ParameterType::INTEGER);
        $db->setQuery($q)->execute();

        if ($db->getAffectedRows() !== 1) {
            return false;
        }

        Factory::getApplication()->getSession()->clear(self::SESSION . $formId);

        return true;
    }

    /** @param list<int> $ids */
    public static function remove(int $formId, array $ids, User $by): int
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));

        if (!$ids) {
            return 0;
        }

        $db = self::db();
        $db->setQuery($db->createQuery()->delete($db->quoteName('#__squidform_invitations'))->where('form_id = :f')
            ->bind(':f', $formId, ParameterType::INTEGER)->whereIn('id', $ids))->execute();
        $n = $db->getAffectedRows();
        Audit::log(null, $formId, (int) $by->id, 'invite_remove', ['count' => $n]);

        return $n;
    }

    // ------------------------------------------------------------- one per browser

    /** The cookie a browser gets after sending a "once per browser" form. */
    private static function cookie(int $formId): array
    {
        return ['sf_sent_' . $formId, hash_hmac('sha256', 'sent|' . $formId, 'squidform-browser|' . (string) Factory::getApplication()->get('secret', ''))];
    }

    public static function browserSent(int $formId): bool
    {
        [$name, $value] = self::cookie($formId);
        $have = (string) Factory::getApplication()->getInput()->cookie->getString($name, '');

        return $have !== '' && hash_equals($value, $have);
    }

    public static function markBrowser(int $formId): void
    {
        [$name, $value] = self::cookie($formId);
        $app = Factory::getApplication();

        if (method_exists($app->getInput()->cookie, 'set')) {
            $app->getInput()->cookie->set($name, $value, [
                'expires'  => time() + 365 * 86400,
                'path'     => rtrim(Uri::root(true), '/') . '/',
                'secure'   => Uri::getInstance()->isSsl(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
    }
}
