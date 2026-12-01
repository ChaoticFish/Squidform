<?php

/**
 * @package     SquidForm
 * @subpackage  com_squidform
 * @license     GNU General Public License version 2 or later
 */

namespace SquidForm\Component\SquidForm\Administrator\Controller;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use SquidForm\Component\SquidForm\Administrator\Engine\Acl;
use SquidForm\Component\SquidForm\Administrator\Engine\Invitations;

\defined('_JEXEC') or die;

/** Invitations (1.1.0): add people, send their links, remove them. Edit permission on the form. */
class InvitationsController extends BaseController
{
    private function back(int $formId): string
    {
        return 'index.php?option=com_squidform&view=invitations&form_id=' . $formId;
    }

    /** The form these tasks are for, if this person may manage its invitations. */
    private function form(): ?int
    {
        $this->checkToken();
        $id = $this->input->post->getInt('form_id', 0);

        if ($id <= 0 || !Acl::can('core.edit', $id)) {
            $this->setRedirect($this->back(0), Text::_('COM_SQUIDFORM_INVITES_NOT_ALLOWED'), 'error');

            return null;
        }

        return $id;
    }

    public function add(): void
    {
        if (($id = $this->form()) === null) {
            return;
        }

        $text = (string) $this->input->post->get('addresses', '', 'raw');
        $file = $this->input->files->get('addresses_file', null, 'raw');

        // A CSV or text file, read as text (never stored).
        if (\is_array($file) && (int) ($file['error'] ?? 4) === 0 && is_uploaded_file((string) $file['tmp_name']) && (int) $file['size'] <= 2 * 1024 * 1024) {
            $text .= "\n" . (string) file_get_contents((string) $file['tmp_name']);
        }

        $r = Invitations::add($id, mb_substr($text, 0, 1000000), (array) $this->input->post->get('groups', [], 'array'), $this->app->getIdentity());
        $this->app->enqueueMessage(Text::sprintf('COM_SQUIDFORM_INVITES_ADDED', $r['added'], $r['skipped']), $r['added'] ? 'success' : 'info');

        if ($r['bad']) {
            $this->app->enqueueMessage(Text::sprintf('COM_SQUIDFORM_INVITES_BAD', htmlspecialchars(implode(' · ', $r['bad']), ENT_QUOTES, 'UTF-8')), 'warning');
        }

        $this->setRedirect($this->back($id));
    }

    public function send(): void
    {
        if (($id = $this->form()) === null) {
            return;
        }

        $which = $this->input->post->getCmd('which', 'new');
        $r     = Invitations::send($id, \in_array($which, ['new', 'waiting', 'ticked'], true) ? $which : 'new',
            (array) $this->input->post->get('cid', [], 'array'),
            (string) $this->input->post->getString('subject', ''), (string) $this->input->post->get('body', '', 'raw'), $this->app->getIdentity());

        $this->app->enqueueMessage(Text::plural('COM_SQUIDFORM_INVITES_N_SENT', $r['sent']), $r['sent'] ? 'success' : 'warning');

        if ($r['failed']) {
            $this->app->enqueueMessage(Text::sprintf('COM_SQUIDFORM_INVITES_N_FAILED', $r['failed']), 'error');
        }

        $this->setRedirect($this->back($id));
    }

    public function delete(): void
    {
        if (($id = $this->form()) === null) {
            return;
        }

        $n = Invitations::remove($id, (array) $this->input->post->get('cid', [], 'array'), $this->app->getIdentity());
        $this->setRedirect($this->back($id), Text::sprintf('COM_SQUIDFORM_INVITES_N_REMOVED', $n), 'success');
    }
}
