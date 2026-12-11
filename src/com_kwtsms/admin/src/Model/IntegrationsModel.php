<?php
/**
 * @package     kwtSMS for Joomla
 * @copyright   Copyright (C) 2025 kwtSMS. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace KwtSMS\Component\Kwtsms\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Filter\InputFilter;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use KwtSMS\Component\Kwtsms\Administrator\Service\SettingsService;
use KwtSMS\Component\Kwtsms\Administrator\Service\UserPhone; // 2026-12-03 18:39 +03: phone field name cleaning, #1957

/**
 * Integrations model for com_kwtsms.
 */
final class IntegrationsModel extends BaseDatabaseModel
{
	/**
	 * Get integration configuration for all supported integrations.
	 *
	 * @return array<string, mixed>
	 */
	public function getIntegrations(): array
	{
		try {
			$settings = new SettingsService($this->getDatabase(), Factory::getApplication()->get('secret', ''));

			return [
				'virtuemart' => [
					'enabled'    => $settings->get('integration_vm_enabled', '0') === '1',
					'events'     => [
						'order_new'           => $settings->get('integration_vm_order_new_enabled', '0') === '1',
						'order_status_update' => $settings->get('integration_vm_order_status_enabled', '0') === '1',
					],
					'recipients' => [
						'customer' => $settings->get('integration_vm_notify_customer', '1') === '1',
						'admin'    => $settings->get('integration_vm_notify_admin', '0') === '1',
					],
				],
				'hikashop' => [
					'enabled'        => $settings->get('integration_hikashop_enabled', '0') === '1',
					'events'         => [
						'order_new'           => $settings->get('integration_hikashop_order_new_enabled', '0') === '1',
						'order_status_update' => $settings->get('integration_hikashop_order_status_enabled', '0') === '1',
					],
					'recipients'     => [
						'customer' => $settings->get('integration_hikashop_notify_customer', '1') === '1',
						'admin'    => $settings->get('integration_hikashop_notify_admin', '0') === '1',
					],
					'statuses'       => array_values(array_filter(array_map(
						'trim',
						explode(',', (string) $settings->get('integration_hikashop_statuses', 'confirmed,shipped,cancelled,refunded'))
					))),
					'status_options' => $this->getHikashopStatuses(),
				],
				'users' => [
					'welcome'     => $settings->get('integration_user_welcome', '0') === '1',
					'notify_admin' => $settings->get('integration_user_notify_admin', '0') === '1',
					'phone_field' => $settings->get('integration_user_phone_field', 'phone') ?: 'phone',
				],
			];
		} catch (\Throwable $e) {
			return [
				'virtuemart' => [
					'enabled'    => false,
					'events'     => ['order_new' => false, 'order_status_update' => false],
					'recipients' => ['customer' => true, 'admin' => false],
				],
				'hikashop' => [
					'enabled'        => false,
					'events'         => ['order_new' => false, 'order_status_update' => false],
					'recipients'     => ['customer' => true, 'admin' => false],
					'statuses'       => [],
					'status_options' => self::HIKASHOP_DEFAULT_STATUSES,
				],
				'users' => ['welcome' => false, 'notify_admin' => false, 'phone_field' => 'phone'],
			];
		}
	}

	private const HIKASHOP_DEFAULT_STATUSES = ['created', 'confirmed', 'shipped', 'cancelled', 'refunded'];

	/**
	 * Order status names configured in HikaShop (statuses are categories of type "status").
	 * Falls back to the stock statuses when HikaShop is not installed.
	 *
	 * @return string[]
	 */
	private function getHikashopStatuses(): array
	{
		try {
			$db    = $this->getDatabase();
			$query = $db->getQuery(true)
				->select($db->quoteName('category_name'))
				->from($db->quoteName('#__hikashop_category'))
				->where($db->quoteName('category_type') . ' = ' . $db->quote('status'))
				->order($db->quoteName('category_ordering') . ' ASC');
			$names = array_values(array_filter(array_map('strval', (array) $db->setQuery($query)->loadColumn())));

			return $names ?: self::HIKASHOP_DEFAULT_STATUSES;
		} catch (\Throwable $e) {
			return self::HIKASHOP_DEFAULT_STATUSES;
		}
	}

	/**
	 * Save integration settings.
	 *
	 * @param array<string, mixed> $data Raw POST data
	 */
	public function saveIntegrations(array $data): bool
	{
		try {
			$filter   = InputFilter::getInstance();
			$settings = new SettingsService($this->getDatabase(), Factory::getApplication()->get('secret', ''));

			$settings->set('integration_vm_enabled', ($data['integration_vm_enabled'] ?? 0) ? '1' : '0');
			$settings->set('integration_vm_order_new_enabled', ($data['integration_vm_order_new'] ?? 0) ? '1' : '0');
			$settings->set('integration_vm_order_status_enabled', ($data['integration_vm_order_status'] ?? 0) ? '1' : '0');
			$settings->set('integration_vm_notify_customer', ($data['integration_vm_customer'] ?? 0) ? '1' : '0');
			$settings->set('integration_vm_notify_admin', ($data['integration_vm_admin'] ?? 0) ? '1' : '0');
			$settings->set('integration_hikashop_enabled', ($data['integration_hikashop_enabled'] ?? 0) ? '1' : '0');
			$settings->set('integration_hikashop_order_new_enabled', ($data['integration_hikashop_order_new'] ?? 0) ? '1' : '0');
			$settings->set('integration_hikashop_order_status_enabled', ($data['integration_hikashop_order_status'] ?? 0) ? '1' : '0');
			$settings->set('integration_hikashop_notify_customer', ($data['integration_hikashop_customer'] ?? 0) ? '1' : '0');
			$settings->set('integration_hikashop_notify_admin', ($data['integration_hikashop_admin'] ?? 0) ? '1' : '0');
			// Keep only plain status names (letters, digits, dash, underscore).
			$statuses = array_filter(array_map(
				static fn ($s): string => preg_replace('/[^A-Za-z0-9_-]/', '', (string) $s) ?? '',
				(array) ($data['integration_hikashop_statuses'] ?? [])
			));
			$settings->set('integration_hikashop_statuses', implode(',', $statuses));
			// 2026-12-03 18:39 +03: Joomla users card settings, #1957
			$settings->set('integration_user_welcome', ($data['integration_user_welcome'] ?? 0) ? '1' : '0');
			$settings->set('integration_user_notify_admin', ($data['integration_user_notify_admin'] ?? 0) ? '1' : '0');
			$settings->set('integration_user_phone_field', UserPhone::cleanFieldName((string) ($data['integration_user_phone_field'] ?? 'phone')));

			return true;
		} catch (\Throwable $e) {
			return false;
		}
	}
}
