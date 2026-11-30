<?php

/**
 * @package     SquidForm
 * @subpackage  com_squidform
 * @license     GNU General Public License version 2 or later
 *
 * $displayData: item, show_ip (bool; admin only — never on the front end)
 */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

$item = $displayData['item'];
$e    = static fn ($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$mod  = (string) $item->modified !== (string) $item->created;
// 1.1.0: an anonymous form's answers carry nobody; Hard ones keep a blurred date only.
$anon = \SquidForm\Component\SquidForm\Administrator\Engine\Anonymity::levelOfForm((int) ($item->form_id ?? 0));
$who  = $anon === 'soft' && !empty($displayData['show_ip']) ? \SquidForm\Component\SquidForm\Administrator\Engine\Anonymity::whoSent((int) $item->id, \Joomla\CMS\Factory::getApplication()->getIdentity()) : null;
?>
<dl class="row small mb-0 sf-details">
	<dt class="col-5"><?php echo Text::_('JGRID_HEADING_ID'); ?></dt><dd class="col-7"><?php echo (int) $item->id; ?></dd>
	<dt class="col-5"><?php echo Text::_('COM_SQUIDFORM_HEADING_STATUS'); ?></dt><dd class="col-7"><?php echo $e(\SquidForm\Component\SquidForm\Administrator\Engine\ApprovalFlow::statusText((string) $item->status, (string) ($item->current_step ?? ''), $item->schema ?? null)); ?><?php echo $item->archived ? ' (' . Text::_('COM_SQUIDFORM_ARCHIVED') . ')' : ''; ?></dd>
	<dt class="col-5"><?php echo Text::_('COM_SQUIDFORM_HEADING_CREATED'); ?></dt><dd class="col-7"><?php echo $anon === 'hard'
		? ((string) $item->created === \SquidForm\Component\SquidForm\Administrator\Engine\Anonymity::NO_DATE ? '—' : HTMLHelper::_('date', $item->created, Text::_('DATE_FORMAT_LC4'), 'UTC'))
		: HTMLHelper::_('date', $item->created, Text::_('DATE_FORMAT_LC5')); ?></dd>
	<?php if ($mod) : ?>
		<dt class="col-5"><?php echo Text::_('COM_SQUIDFORM_EXPORT_COL_MODIFIED'); ?></dt><dd class="col-7"><?php echo HTMLHelper::_('date', $item->modified, Text::_('DATE_FORMAT_LC5')); ?><?php echo !empty($item->modified_by_name) ? ' — ' . $e($item->modified_by_name) : ''; ?></dd>
	<?php endif; ?>
	<?php if ($anon !== '') : ?>
		<dt class="col-5"><?php echo Text::_('COM_SQUIDFORM_HEADING_USER'); ?></dt><dd class="col-7"><?php echo Text::_('COM_SQUIDFORM_ANON_NOBODY'); ?> <span class="badge bg-secondary"><?php echo Text::_('COM_SQUIDFORM_ANON_' . strtoupper($anon) . '_BADGE'); ?></span></dd>
	<?php else : ?>
		<dt class="col-5"><?php echo Text::_('COM_SQUIDFORM_HEADING_USER'); ?></dt><dd class="col-7"><?php echo $item->user_id ? $e($item->user_name) : Text::_('COM_SQUIDFORM_GUEST'); ?></dd>
	<?php endif; ?>
	<?php if (!empty($displayData['show_ip']) && $anon === '') : ?>
		<dt class="col-5"><?php echo Text::_('COM_SQUIDFORM_IP'); ?></dt><dd class="col-7"><?php echo $e($item->ip); ?></dd>
	<?php endif; ?>
	<dt class="col-5"><?php echo Text::_('COM_SQUIDFORM_HEADING_VERSION'); ?></dt><dd class="col-7"><?php echo (int) $item->version_no; ?></dd>
	<dt class="col-5">UID</dt><dd class="col-7"><span class="font-monospace small text-break"><?php echo $e($item->uid); ?></span></dd>
</dl>
<?php if ($who) : ?>
	<div class="card card-body mt-2 border-warning sf-anon-who" role="group" aria-labelledby="sf-anon-who-<?php echo (int) $item->id; ?>">
		<p class="fw-semibold small mb-1" id="sf-anon-who-<?php echo (int) $item->id; ?>"><?php echo Text::_('COM_SQUIDFORM_ANON_WHO_TITLE'); ?></p>
		<p class="small text-body-secondary mb-2"><?php echo Text::_('COM_SQUIDFORM_ANON_WHO_NOTE'); ?></p>
		<dl class="row small mb-0">
			<dt class="col-5"><?php echo Text::_('COM_SQUIDFORM_HEADING_USER'); ?></dt><dd class="col-7"><?php echo (int) $who->user_id ? $e($who->name . ' (' . $who->username . ')') : Text::_('COM_SQUIDFORM_GUEST'); ?></dd>
			<dt class="col-5"><?php echo Text::_('COM_SQUIDFORM_IP'); ?></dt><dd class="col-7"><?php echo $e($who->ip); ?></dd>
			<dt class="col-5"><?php echo Text::_('COM_SQUIDFORM_HEADING_CREATED'); ?></dt><dd class="col-7"><?php echo HTMLHelper::_('date', $who->created, Text::_('DATE_FORMAT_LC5')); ?></dd>
		</dl>
	</div>
<?php endif; ?>
