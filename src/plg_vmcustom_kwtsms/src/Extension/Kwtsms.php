<?php
/**
 * @package     kwtSMS for Joomla
 * @copyright   Copyright (C) 2025 kwtSMS. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace KwtSMS\Plugin\Vmcustom\Kwtsms\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\SubscriberInterface;
use KwtSMS\Component\Kwtsms\Administrator\Service\KwtSmsApiClient;
use KwtSMS\Component\Kwtsms\Administrator\Service\OrderEvents;
use KwtSMS\Component\Kwtsms\Administrator\Service\SettingsService;
use KwtSMS\Component\Kwtsms\Administrator\Service\SmsService; // 2026-12-03 18:39 +03: admin alert, #1957
use KwtSMS\Component\Kwtsms\Administrator\Service\TemplateResolver;

/**
 * kwtSMS VirtueMart plugin.
 * Sends SMS notifications for new orders and order status changes.
 *
 * Verified against VirtueMart 4.x event names:
 * - plgVmOnUserOrder: fires when a customer places an order
 * - plgVmOnOrderStatusChange: fires when admin changes order status
 */
final class Kwtsms extends CMSPlugin implements SubscriberInterface
{
    /**
     * Returns subscribed Joomla event names.
     * VirtueMart events are handled via direct method calls (plgVm* methods below).
     *
     * @return string[]
     */
    #[\Override]
    public static function getSubscribedEvents(): array
    {
        return [];
    }

    /**
     * VirtueMart hook: fires when a customer places a new order.
     *
     * @param object $cart  VirtueMart cart object
     * @param array  $order VirtueMart order data array
     *
     * @return bool
     */
    public function plgVmOnUserOrder(object $cart, array &$order): bool
    {
        try {
            $settings = $this->getSettingsService();

            if ($settings === null || !$settings->isGatewayReady()) {
                return true;
            }

            if ($settings->get('integration_vm_order_new_enabled', '0') !== '1') {
                return true;
            }

            // 2026-12-03 18:39 +03: admin alert for a new order. The integration_vm_notify_admin setting was
            // saved but never read before. Runs before the customer path so a missing customer phone does not skip it. #1957
            $this->notifyAdminNewOrder($settings, $order);

            $billingAddress = $order['details']['BT'] ?? null;

            if ($billingAddress === null) {
                return true;
            }

            $rawPhone = $billingAddress->phone_1 ?? $billingAddress->phone_2 ?? '';

            if (empty($rawPhone)) {
                return true;
            }

            $client = $this->getApiClient($settings);

            if ($client === null) {
                return true;
            }

            $phone = $client->normalize($rawPhone);

            if (empty($phone)) {
                return true;
            }

            $resolver = $this->getTemplateResolver();

            if ($resolver === null) {
                return true;
            }

            $locale       = !empty($billingAddress->language) ? $billingAddress->language : (string) Factory::getLanguage()->getTag();
            $shopName     = Factory::getApplication()->get('sitename', 'Our Shop');
            $orderId      = $order['details']['BT']->virtuemart_order_id ?? '';
            $orderTotal   = $order['details']['BT']->order_total ?? '';
            $firstName    = $billingAddress->first_name ?? '';
            $lastName     = $billingAddress->last_name ?? '';
            $customerName = trim($firstName . ' ' . $lastName) ?: 'Customer';

            $message = $resolver->resolve('order_new', $locale, [
                'customer_name' => $customerName,
                'order_id'      => (string) $orderId,
                'order_total'   => (string) $orderTotal,
                'shop_name'     => $shopName,
            ]);

            if (empty($message)) {
                return true;
            }

            // 2026-11-07 03:32 +03: install seeds sender_id as '' so the get() default never applied (ERR002); task int-rerelease-number.
            $sender = $settings->get('sender_id', 'KWT-SMS') ?: 'KWT-SMS';

            $client->send([$phone], $message, $sender, $settings, null, 'customer');
        } catch (\Throwable $e) {
            // Log but never crash VirtueMart order placement
        }

        return true;
    }

    /**
     * VirtueMart hook: fires when an admin changes an order status.
     *
     * @param array  $orders    Array of order objects
     * @param string $oldStatus Previous status code
     * @param string $newStatus New status code
     *
     * @return bool
     */
    public function plgVmOnOrderStatusChange(array &$orders, string $oldStatus, string $newStatus): bool
    {
        try {
            $settings = $this->getSettingsService();

            if ($settings === null || !$settings->isGatewayReady()) {
                return true;
            }

            if ($settings->get('integration_vm_order_status_enabled', '0') !== '1') {
                return true;
            }

            $client = $this->getApiClient($settings);

            if ($client === null) {
                return true;
            }

            $resolver = $this->getTemplateResolver();

            if ($resolver === null) {
                return true;
            }

            // 2026-11-07 03:32 +03: install seeds sender_id as '' so the get() default never applied (ERR002); task int-rerelease-number.
            $sender   = $settings->get('sender_id', 'KWT-SMS') ?: 'KWT-SMS';
            $shopName = Factory::getApplication()->get('sitename', 'Our Shop');

            foreach ($orders as $order) {
                $billingAddress = $order->BT ?? null;

                if ($billingAddress === null) {
                    continue;
                }

                $rawPhone = OrderEvents::phone($billingAddress, 'phone_1', 'phone_2');

                if ($rawPhone === '') {
                    continue;
                }

                $phone = $client->normalize($rawPhone);

                if (empty($phone)) {
                    continue;
                }

                $locale       = (string) Factory::getLanguage()->getTag();
                $customerName = OrderEvents::customerName($billingAddress, 'first_name', 'last_name');
                $orderId      = $order->virtuemart_order_id ?? '';

                $placeholders = [
                    'customer_name' => $customerName,
                    'order_id'      => (string) $orderId,
                    'order_status'  => $newStatus,
                    'shop_name'     => $shopName,
                ];

                // Shipped, cancelled and refunded have their own template; other statuses, or an empty
                // dedicated template, use order_status_update.
                $message = OrderEvents::firstMessage(
                    static fn (string $key): string => $resolver->resolve($key, $locale, $placeholders),
                    OrderEvents::templateKeys('vm', $newStatus)
                );

                if (empty($message)) {
                    continue;
                }

                $client->send([$phone], $message, $sender, $settings, null, 'customer');
            }
        } catch (\Throwable $e) {
            // Log but never crash VirtueMart order management
        }

        return true;
    }

    /**
     * 2026-12-03 18:39 +03: SMS the admin numbers (admin_phone setting) about a new order, if "Notify Admin" is on. #1957
     */
    private function notifyAdminNewOrder(SettingsService $settings, array $order): void
    {
        try {
            if ($settings->get('integration_vm_notify_admin', '0') !== '1') {
                return;
            }

            $sms = SmsService::fromJoomla();

            if ($sms === null) {
                return;
            }

            $bt = $order['details']['BT'] ?? null;

            $sms->notifyAdmins(
                'admin_order_new',
                (string) Factory::getLanguage()->getTag(),
                [
                    'customer_name' => trim((string) ($bt->first_name ?? '') . ' ' . (string) ($bt->last_name ?? '')),
                    'order_id'      => (string) ($bt->virtuemart_order_id ?? ''),
                    'order_total'   => (string) ($bt->order_total ?? ''),
                    'shop_name'     => (string) Factory::getApplication()->get('sitename', ''),
                ],
                'New order #{order_id} ({order_total}) from {customer_name} at {shop_name}.'
            );
        } catch (\Throwable $e) {
            // Never crash VirtueMart order handling.
        }
    }

    /**
     * Build an API client from stored credentials. Returns null if credentials are missing.
     */
    private function getApiClient(SettingsService $settings): ?KwtSmsApiClient
    {
        $credentials = $settings->getCredentials();

        if (empty($credentials['username'])) {
            return null;
        }

        return new KwtSmsApiClient($credentials['username'], $credentials['password']);
    }

    /**
     * Load SettingsService from the component DI container.
     */
    private function getSettingsService(): ?SettingsService
    {
        try {
            return Factory::getContainer()->get(SettingsService::class);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Load TemplateResolver from the component DI container.
     */
    private function getTemplateResolver(): ?TemplateResolver
    {
        try {
            return Factory::getContainer()->get(TemplateResolver::class);
        } catch (\Throwable $e) {
            return null;
        }
    }
}
