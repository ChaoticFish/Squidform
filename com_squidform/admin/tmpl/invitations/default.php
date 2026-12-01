<?php

/**
 * @package     SquidForm
 * @subpackage  com_squidform
 * @license     GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var \SquidForm\Component\SquidForm\Administrator\View\Invitations\HtmlView $this */

HTMLHelper::_('behavior.multiselect');
$url = Route::_('index.php?option=com_squidform&view=invitations');
?>
<p><?php echo Text::_('COM_SQUIDFORM_INVITES_INTRO'); ?></p>

<form action="<?php echo $url; ?>" method="get" class="d-flex flex-wrap gap-2 align-items-end mb-3">
	<input type="hidden" name="option" value="com_squidform">
	<input type="hidden" name="view" value="invitations">
	<div>
		<label class="form-label" for="sf-inv-form"><?php echo Text::_('COM_SQUIDFORM_HEADING_FORM'); ?></label>
		<select class="form-select" id="sf-inv-form" name="form_id" onchange="this.form.submit()">
			<option value="0"><?php echo Text::_('COM_SQUIDFORM_INVITES_PICK_FORM'); ?></option>
			<?php foreach ($this->forms as $id => $title) : ?>
				<option value="<?php echo (int) $id; ?>"<?php echo $id === $this->formId ? ' selected' : ''; ?>><?php echo $this->escape($title); ?></option>
			<?php endforeach; ?>
		</select>
	</div>
	<noscript><button type="submit" class="btn btn-primary"><?php echo Text::_('JSEARCH_FILTER_SUBMIT'); ?></button></noscript>
</form>

<?php if ($this->formId) : ?>
	<?php if (!$this->isOn) : ?>
		<div class="alert alert-info"><?php echo Text::_('COM_SQUIDFORM_INVITES_NOT_ON'); ?></div>
	<?php endif; ?>
	<?php if ($this->hard) : ?>
		<div class="alert alert-secondary"><?php echo Text::_('COM_SQUIDFORM_INVITES_HARD'); ?></div>
	<?php endif; ?>

	<details class="card card-body mb-3" <?php echo $this->rows ? '' : 'open'; ?>>
		<summary class="fw-semibold"><?php echo Text::_('COM_SQUIDFORM_INVITES_ADD'); ?></summary>
		<form action="<?php echo $url; ?>" method="post" enctype="multipart/form-data" class="mt-2" id="sf-inv-add">
			<div class="mb-2">
				<label class="form-label" for="sf-inv-addresses"><?php echo Text::_('COM_SQUIDFORM_INVITES_ADDRESSES'); ?></label>
				<textarea class="form-control" id="sf-inv-addresses" name="addresses" rows="5" aria-describedby="sf-inv-addresses-help"></textarea>
				<div class="form-text" id="sf-inv-addresses-help"><?php echo Text::_('COM_SQUIDFORM_INVITES_ADDRESSES_HELP'); ?></div>
			</div>
			<div class="mb-2">
				<label class="form-label" for="sf-inv-file"><?php echo Text::_('COM_SQUIDFORM_INVITES_FILE'); ?></label>
				<input class="form-control" type="file" id="sf-inv-file" name="addresses_file" accept=".csv,.txt,text/csv,text/plain">
			</div>
			<div class="mb-2">
				<label class="form-label" for="sf-inv-groups"><?php echo Text::_('COM_SQUIDFORM_INVITES_GROUPS'); ?></label>
				<select class="form-select" id="sf-inv-groups" name="groups[]" multiple size="6">
					<?php foreach ($this->groups as $g) : ?>
						<option value="<?php echo (int) $g->id; ?>"><?php echo $this->escape($g->title); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<input type="hidden" name="form_id" value="<?php echo (int) $this->formId; ?>">
			<input type="hidden" name="task" value="invitations.add">
			<?php echo HTMLHelper::_('form.token'); ?>
			<button type="submit" class="btn btn-primary"><?php echo Text::_('COM_SQUIDFORM_INVITES_ADD'); ?></button>
		</form>
	</details>

	<form action="<?php echo $url; ?>" method="post" name="adminForm" id="adminForm">
		<?php if (!$this->rows) : ?>
			<div class="alert alert-info"><?php echo Text::_('COM_SQUIDFORM_INVITES_EMPTY'); ?></div>
		<?php else : ?>
			<fieldset class="card card-body mb-3" id="sf-inv-send">
				<legend class="h6"><?php echo Text::_('COM_SQUIDFORM_INVITES_SEND'); ?></legend>
				<div class="mb-2" role="radiogroup" aria-label="<?php echo $this->escape(Text::_('COM_SQUIDFORM_INVITES_SEND')); ?>">
					<?php foreach (array_filter(['new' => true, 'waiting' => !$this->hard, 'ticked' => true]) as $w => $on) : ?>
						<div class="form-check">
							<input class="form-check-input" type="radio" name="which" id="sf-inv-which-<?php echo $w; ?>" value="<?php echo $w; ?>"<?php echo $w === 'new' ? ' checked' : ''; ?>>
							<label class="form-check-label" for="sf-inv-which-<?php echo $w; ?>"><?php echo Text::_('COM_SQUIDFORM_INVITES_SEND_' . strtoupper($w)); ?></label>
						</div>
					<?php endforeach; ?>
				</div>
				<div class="mb-2">
					<label class="form-label" for="sf-inv-subject"><?php echo Text::_('COM_SQUIDFORM_INVITES_SUBJECT'); ?></label>
					<input class="form-control" id="sf-inv-subject" name="subject" maxlength="200" value="<?php echo $this->escape(Text::sprintf('COM_SQUIDFORM_INVITE_MAIL_SUBJECT', $this->forms[$this->formId] ?? '')); ?>">
				</div>
				<div class="mb-2">
					<label class="form-label" for="sf-inv-body"><?php echo Text::_('COM_SQUIDFORM_INVITES_BODY'); ?></label>
					<textarea class="form-control" id="sf-inv-body" name="body" rows="6" aria-describedby="sf-inv-body-help"><?php echo $this->escape(str_replace('\n', "\n", Text::_('COM_SQUIDFORM_INVITE_MAIL_BODY'))); ?></textarea>
					<div class="form-text" id="sf-inv-body-help"><?php echo Text::_('COM_SQUIDFORM_INVITES_BODY_HELP'); ?></div>
				</div>
				<div><button type="button" class="btn btn-primary" id="sf-inv-send-btn" onclick="Joomla.submitbutton('invitations.send')"><?php echo Text::_('COM_SQUIDFORM_INVITES_SEND'); ?></button></div>
			</fieldset>

			<table class="table" id="sf-invitations">
				<caption class="visually-hidden"><?php echo Text::_('COM_SQUIDFORM_INVITES_TITLE'); ?></caption>
				<thead><tr>
					<td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
					<th scope="col"><?php echo Text::_('COM_SQUIDFORM_INVITES_EMAIL'); ?></th>
					<th scope="col"><?php echo Text::_('COM_SQUIDFORM_INVITES_ACCOUNT'); ?></th>
					<th scope="col"><?php echo Text::_('COM_SQUIDFORM_INVITES_SENT'); ?></th>
					<th scope="col"><?php echo Text::_('COM_SQUIDFORM_INVITES_ANSWERED'); ?></th>
				</tr></thead>
				<tbody>
				<?php foreach ($this->rows as $i => $r) : ?>
					<tr>
						<td class="text-center"><?php echo HTMLHelper::_('grid.id', $i, (int) $r->id, false, 'cid', 'cb', (string) $r->email); ?></td>
						<td><?php echo $this->escape($r->email); ?></td>
						<td><?php echo $r->user_name ? $this->escape($r->user_name) : '—'; ?></td>
						<td><?php echo $r->sent_at ? HTMLHelper::_('date', $r->sent_at, Text::_('DATE_FORMAT_LC5')) . ((int) $r->sends > 1 ? ' (×' . (int) $r->sends . ')' : '') : Text::_('COM_SQUIDFORM_INVITES_NOT_SENT'); ?></td>
						<td><?php echo (int) $r->used ? Text::_('COM_SQUIDFORM_INVITES_YES') . ($r->used_at ? ', ' . HTMLHelper::_('date', $r->used_at, Text::_('DATE_FORMAT_LC5')) : '') : Text::_('COM_SQUIDFORM_INVITES_NO'); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
		<input type="hidden" name="form_id" value="<?php echo (int) $this->formId; ?>">
		<input type="hidden" name="task" value="">
		<input type="hidden" name="boxchecked" value="0">
		<?php echo HTMLHelper::_('form.token'); ?>
	</form>
<?php endif; ?>
