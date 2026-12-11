<?php
/**
 * @package     kwtSMS for Joomla
 * @copyright   Copyright (C) 2025 kwtSMS. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Router\Route;

HTMLHelper::_('stylesheet', 'media/com_kwtsms/css/kwtsms.css');

$vm = $this->integrations['virtuemart'];
$hk = $this->integrations['hikashop'];
$us = $this->integrations['users']; // 2026-12-03 18:39 +03: Joomla users card, #1957
?>

<?php include JPATH_COMPONENT_ADMINISTRATOR . '/tmpl/layout/tabs.php'; ?>

<div class="container-fluid mt-3">
	<?php
	// 2026-12-03 19:54 +03: the events below run in plugins; a disabled plugin sends nothing (1.3.x left them disabled), #1957.
	$offPlugins = [];
	foreach (['system' => 'Users', 'vmcustom' => 'VirtueMart', 'hikashop' => 'HikaShop'] as $kwtsmsGroup => $kwtsmsFor) {
		// Warn about the HikaShop plugin only on a site that has HikaShop.
		if ($kwtsmsGroup === 'hikashop' && !is_dir(JPATH_ADMINISTRATOR . '/components/com_hikashop')) {
			continue;
		}

		if (!PluginHelper::isEnabled($kwtsmsGroup, 'kwtsms')) {
			$offPlugins[] = 'kwtSMS ' . $kwtsmsGroup . ' (' . $kwtsmsFor . ')';
		}
	}
	?>
	<?php if ($offPlugins) : ?>
		<div class="alert alert-warning">
			<?php echo Text::sprintf('COM_KWTSMS_PLUGINS_OFF', htmlspecialchars(implode(', ', $offPlugins), ENT_QUOTES, 'UTF-8')); ?>
			<a href="<?php echo Route::_('index.php?option=com_plugins&view=plugins&filter[search]=kwtsms', false); ?>"><?php echo Text::_('COM_KWTSMS_PLUGINS_OPEN'); ?></a>
		</div>
	<?php endif; ?>
	<form method="post" action="<?php echo Route::_('index.php?option=com_kwtsms&task=integrations.save', false); ?>">
		<?php echo HTMLHelper::_('form.token'); ?>

		<!-- VirtueMart Integration -->
		<div class="card mb-3">
			<div class="card-header kwtsms-card-header">
				<?php echo Text::_('COM_KWTSMS_INTEGRATION_VM'); ?>
			</div>
			<div class="card-body">

				<div class="row mb-3">
					<label class="col-sm-3 col-form-label"><?php echo Text::_('COM_KWTSMS_INTEGRATION_ENABLED'); ?></label>
					<div class="col-sm-9">
						<div class="form-check form-switch">
							<input class="form-check-input" type="checkbox" role="switch"
								   id="vm_enabled" name="integration_vm_enabled" value="1"
								   <?php echo $vm['enabled'] ? 'checked' : ''; ?>>
							<label class="form-check-label" for="vm_enabled">
								<?php echo $vm['enabled'] ? Text::_('JENABLED') : Text::_('JDISABLED'); ?>
							</label>
						</div>
					</div>
				</div>

				<div class="row mb-3">
					<label class="col-sm-3 col-form-label"><?php echo Text::_('COM_KWTSMS_EVENT_ORDER_NEW'); ?></label>
					<div class="col-sm-9">
						<div class="form-check">
							<input class="form-check-input" type="checkbox" name="integration_vm_order_new" value="1"
								   id="vm_order_new" <?php echo $vm['events']['order_new'] ? 'checked' : ''; ?>>
							<label class="form-check-label" for="vm_order_new"><?php echo Text::_('COM_KWTSMS_EVENT_ORDER_NEW'); ?></label>
						</div>
					</div>
				</div>

				<div class="row mb-3">
					<label class="col-sm-3 col-form-label"><?php echo Text::_('COM_KWTSMS_EVENT_ORDER_STATUS'); ?></label>
					<div class="col-sm-9">
						<div class="form-check">
							<input class="form-check-input" type="checkbox" name="integration_vm_order_status" value="1"
								   id="vm_order_status" <?php echo $vm['events']['order_status_update'] ? 'checked' : ''; ?>>
							<label class="form-check-label" for="vm_order_status"><?php echo Text::_('COM_KWTSMS_EVENT_ORDER_STATUS'); ?></label>
						</div>
					</div>
				</div>

				<div class="row mb-3">
					<label class="col-sm-3 col-form-label"><?php echo Text::_('COM_KWTSMS_RECIPIENT_CUSTOMER'); ?></label>
					<div class="col-sm-9">
						<div class="form-check">
							<input class="form-check-input" type="checkbox" name="integration_vm_customer" value="1"
								   id="vm_customer" <?php echo $vm['recipients']['customer'] ? 'checked' : ''; ?>>
							<label class="form-check-label" for="vm_customer"><?php echo Text::_('COM_KWTSMS_RECIPIENT_CUSTOMER'); ?></label>
						</div>
					</div>
				</div>

				<div class="row mb-3">
					<label class="col-sm-3 col-form-label"><?php echo Text::_('COM_KWTSMS_RECIPIENT_ADMIN'); ?></label>
					<div class="col-sm-9">
						<div class="form-check">
							<input class="form-check-input" type="checkbox" name="integration_vm_admin" value="1"
								   id="vm_admin" <?php echo $vm['recipients']['admin'] ? 'checked' : ''; ?>>
							<label class="form-check-label" for="vm_admin"><?php echo Text::_('COM_KWTSMS_RECIPIENT_ADMIN'); ?></label>
						</div>
					</div>
				</div>

			</div>
		</div>

		<!-- HikaShop Integration -->
		<div class="card mb-3">
			<div class="card-header kwtsms-card-header">
				<?php echo Text::_('COM_KWTSMS_INTEGRATION_HIKASHOP'); ?>
			</div>
			<div class="card-body">
				<div class="row mb-3">
					<label class="col-sm-3 col-form-label"><?php echo Text::_('COM_KWTSMS_INTEGRATION_ENABLED'); ?></label>
					<div class="col-sm-9">
						<div class="form-check form-switch">
							<input class="form-check-input" type="checkbox" role="switch" id="hikashop_enabled"
								   name="integration_hikashop_enabled" value="1" <?php echo $hk['enabled'] ? 'checked' : ''; ?>>
							<label class="form-check-label" for="hikashop_enabled">
								<?php echo $hk['enabled'] ? Text::_('JENABLED') : Text::_('JDISABLED'); ?>
							</label>
						</div>
					</div>
				</div>
				<div class="row mb-3">
					<label class="col-sm-3 col-form-label"><?php echo Text::_('COM_KWTSMS_EVENT_ORDER_NEW'); ?></label>
					<div class="col-sm-9">
						<div class="form-check form-switch">
							<input class="form-check-input" type="checkbox" role="switch" id="hikashop_order_new"
								   name="integration_hikashop_order_new" value="1" <?php echo $hk['events']['order_new'] ? 'checked' : ''; ?>>
							<label class="form-check-label" for="hikashop_order_new"><?php echo Text::_('COM_KWTSMS_EVENT_ORDER_NEW'); ?></label>
						</div>
					</div>
				</div>
				<div class="row mb-3">
					<label class="col-sm-3 col-form-label"><?php echo Text::_('COM_KWTSMS_EVENT_ORDER_STATUS'); ?></label>
					<div class="col-sm-9">
						<div class="form-check form-switch">
							<input class="form-check-input" type="checkbox" role="switch" id="hikashop_order_status"
								   name="integration_hikashop_order_status" value="1" <?php echo $hk['events']['order_status_update'] ? 'checked' : ''; ?>>
							<label class="form-check-label" for="hikashop_order_status"><?php echo Text::_('COM_KWTSMS_EVENT_ORDER_STATUS'); ?></label>
						</div>
					</div>
				</div>
				<div class="row mb-3">
					<label class="col-sm-3 col-form-label" for="hikashop_statuses"><?php echo Text::_('COM_KWTSMS_HIKASHOP_STATUSES'); ?></label>
					<div class="col-sm-6">
						<select class="form-select" id="hikashop_statuses" name="integration_hikashop_statuses[]" multiple size="6">
							<?php foreach ($hk['status_options'] as $kwtsmsStatus) : ?>
								<option value="<?php echo htmlspecialchars($kwtsmsStatus, ENT_QUOTES, 'UTF-8'); ?>"
									<?php echo in_array(strtolower($kwtsmsStatus), array_map('strtolower', $hk['statuses']), true) ? 'selected' : ''; ?>>
									<?php echo htmlspecialchars($kwtsmsStatus, ENT_QUOTES, 'UTF-8'); ?>
								</option>
							<?php endforeach; ?>
						</select>
						<div class="form-text"><?php echo Text::_('COM_KWTSMS_HIKASHOP_STATUSES_HINT'); ?></div>
					</div>
				</div>
				<div class="row mb-3">
					<label class="col-sm-3 col-form-label"><?php echo Text::_('COM_KWTSMS_RECIPIENT_CUSTOMER'); ?></label>
					<div class="col-sm-9">
						<div class="form-check">
							<input class="form-check-input" type="checkbox" name="integration_hikashop_customer" value="1"
								   id="hikashop_customer" <?php echo $hk['recipients']['customer'] ? 'checked' : ''; ?>>
							<label class="form-check-label" for="hikashop_customer"><?php echo Text::_('COM_KWTSMS_RECIPIENT_CUSTOMER'); ?></label>
						</div>
					</div>
				</div>
				<div class="row mb-3">
					<label class="col-sm-3 col-form-label"><?php echo Text::_('COM_KWTSMS_RECIPIENT_ADMIN'); ?></label>
					<div class="col-sm-9">
						<div class="form-check">
							<input class="form-check-input" type="checkbox" name="integration_hikashop_admin" value="1"
								   id="hikashop_admin" <?php echo $hk['recipients']['admin'] ? 'checked' : ''; ?>>
							<label class="form-check-label" for="hikashop_admin"><?php echo Text::_('COM_KWTSMS_RECIPIENT_ADMIN'); ?></label>
						</div>
					</div>
				</div>
			</div>
		</div>

		<!-- 2026-12-03 18:39 +03: Joomla users integration card, #1957 -->
		<div class="card mb-3">
			<div class="card-header kwtsms-card-header">
				<?php echo Text::_('COM_KWTSMS_INTEGRATION_USERS'); ?>
			</div>
			<div class="card-body">
				<div class="row mb-3">
					<label class="col-sm-3 col-form-label"><?php echo Text::_('COM_KWTSMS_USER_WELCOME'); ?></label>
					<div class="col-sm-9">
						<div class="form-check form-switch">
							<input class="form-check-input" type="checkbox" role="switch" id="user_welcome"
								   name="integration_user_welcome" value="1" <?php echo $us['welcome'] ? 'checked' : ''; ?>>
							<label class="form-check-label" for="user_welcome"><?php echo Text::_('COM_KWTSMS_USER_WELCOME_HINT'); ?></label>
						</div>
					</div>
				</div>
				<div class="row mb-3">
					<label class="col-sm-3 col-form-label"><?php echo Text::_('COM_KWTSMS_USER_NOTIFY_ADMIN'); ?></label>
					<div class="col-sm-9">
						<div class="form-check form-switch">
							<input class="form-check-input" type="checkbox" role="switch" id="user_notify_admin"
								   name="integration_user_notify_admin" value="1" <?php echo $us['notify_admin'] ? 'checked' : ''; ?>>
							<label class="form-check-label" for="user_notify_admin"><?php echo Text::_('COM_KWTSMS_USER_NOTIFY_ADMIN_HINT'); ?></label>
						</div>
					</div>
				</div>
				<div class="row mb-3">
					<label class="col-sm-3 col-form-label" for="user_phone_field"><?php echo Text::_('COM_KWTSMS_USER_PHONE_FIELD'); ?></label>
					<div class="col-sm-6">
						<input type="text" class="form-control" id="user_phone_field" name="integration_user_phone_field"
							   maxlength="50" value="<?php echo htmlspecialchars($us['phone_field'], ENT_QUOTES, 'UTF-8'); ?>">
						<div class="form-text"><?php echo Text::_('COM_KWTSMS_USER_PHONE_FIELD_HINT'); ?></div>
					</div>
				</div>
			</div>
		</div>

		<!-- Coming Soon -->
		<div class="card mb-3 border-dashed">
			<div class="card-body text-muted text-center py-4">
				<?php echo Text::_('COM_KWTSMS_COMING_SOON'); ?>
			</div>
		</div>

		<button type="submit" class="btn btn-kwtsms"><?php echo Text::_('COM_KWTSMS_SAVE'); ?></button>
	</form>
</div>
