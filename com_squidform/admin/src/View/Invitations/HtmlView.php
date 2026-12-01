<?php

/**
 * @package     SquidForm
 * @subpackage  com_squidform
 * @license     GNU General Public License version 2 or later
 */

namespace SquidForm\Component\SquidForm\Administrator\View\Invitations;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use SquidForm\Component\SquidForm\Administrator\Engine\Acl;
use SquidForm\Component\SquidForm\Administrator\Engine\Anonymity;
use SquidForm\Component\SquidForm\Administrator\Engine\FormRepository;
use SquidForm\Component\SquidForm\Administrator\Engine\Invitations;
use SquidForm\Component\SquidForm\Administrator\Engine\SubmissionStore;

\defined('_JEXEC') or die;

/**
 * Invitations (1.1.0): the people invited to a by-invitation form, adding
 * them (addresses or user groups) and sending their one-time links.
 * Needs Edit permission on the form.
 */
class HtmlView extends BaseHtmlView
{
    public array $forms = [];
    public int $formId = 0;
    public array $rows = [];
    public bool $isOn = false;
    public bool $hard = false;
    public array $groups = [];

    public function display($tpl = null): void
    {
        $app          = Factory::getApplication();
        $ids          = Acl::forms('core.edit');
        $this->formId = $app->getUserStateFromRequest('com_squidform.invitations.form_id', 'form_id', 0, 'int');

        if ($ids) {
            $db = SubmissionStore::db();

            foreach ($db->setQuery(
                $db->createQuery()->select(['id', 'title'])->from($db->quoteName('#__squidform_forms'))
                    ->whereIn($db->quoteName('id'), $ids)->where('state <> 2')->order('title')
            )->loadObjectList() as $r) {
                $this->forms[(int) $r->id] = (string) $r->title;
            }

            $this->groups = $db->setQuery(
                $db->createQuery()->select(['id', 'title'])->from($db->quoteName('#__usergroups'))->order('lft')
            )->loadObjectList();
        }

        if (!isset($this->forms[$this->formId])) {
            $this->formId = 0;
        }

        if ($this->formId) {
            $loaded     = FormRepository::load($this->formId, null, false);
            $this->isOn = Invitations::on($loaded['schema'] ?? null);
            $this->hard = Anonymity::levelOfForm($this->formId) === 'hard';
            $this->rows = Invitations::listFor($this->formId);
        }

        ToolbarHelper::title(Text::_('COM_SQUIDFORM_INVITES_TITLE'), 'envelope');
        $tb = $this->getDocument()->getToolbar();

        if ($this->rows) {
            $tb->delete('invitations.delete', 'JTOOLBAR_DELETE')->listCheck(true);
        }

        $tb->linkButton('back', 'COM_SQUIDFORM_SUBMENU_FORMS')->url('index.php?option=com_squidform&view=forms')->icon('icon-list');

        parent::display($tpl);
    }
}
