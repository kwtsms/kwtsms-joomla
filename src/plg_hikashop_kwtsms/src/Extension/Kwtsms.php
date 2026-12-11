<?php
/**
 * @package     kwtSMS for Joomla
 * @copyright   Copyright (C) 2025 kwtSMS. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace KwtSMS\Plugin\Hikashop\Kwtsms\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\Event;
use Joomla\Event\SubscriberInterface;
use KwtSMS\Component\Kwtsms\Administrator\Service\KwtSmsApiClient;
use KwtSMS\Component\Kwtsms\Administrator\Service\OrderEvents;
use KwtSMS\Component\Kwtsms\Administrator\Service\SettingsService;
use KwtSMS\Component\Kwtsms\Administrator\Service\SmsService;
use KwtSMS\Component\Kwtsms\Administrator\Service\TemplateResolver;

/**
 * kwtSMS HikaShop plugin.
 * Sends SMS for new orders (customer and admin) and for order status changes.
 *
 * HikaShop events (developer documentation, Order API):
 * - onAfterOrderCreate(&$order, &$send_email): after an order is created
 * - onAfterOrderUpdate(&$order, &$send_email): after an order is updated; $order->order_status is the new
 *   status (empty when the status is not changing) and $order->old holds the previous order data
 */
final class Kwtsms extends CMSPlugin implements SubscriberInterface
{
    /**
     * @return array<string, string>
     */
    #[\Override]
    public static function getSubscribedEvents(): array
    {
        return [
            'onAfterOrderCreate' => 'onAfterOrderCreate',
            'onAfterOrderUpdate' => 'onAfterOrderUpdate',
        ];
    }

    public function onAfterOrderCreate(Event $event): void
    {
        try {
            $order = $event->getArguments()[0] ?? null;

            if (!is_object($order)) {
                return;
            }

            $settings = $this->getSettingsService();

            if ($settings === null || !$settings->isGatewayReady()) {
                return;
            }

            if ($settings->get('integration_hikashop_enabled', '0') !== '1'
                || $settings->get('integration_hikashop_order_new_enabled', '0') !== '1') {
                return;
            }

            $full = $this->loadOrder($order);

            // Admin alert first, so a missing customer phone does not skip it.
            $this->notifyAdminNewOrder($settings, $full);

            if ($settings->get('integration_hikashop_notify_customer', '1') !== '1') {
                return;
            }

            $billing = $full->billing_address ?? null;
            $phone   = $this->normalizedPhone($settings, $billing);

            if ($phone === '') {
                return;
            }

            $resolver = $this->getTemplateResolver();

            if ($resolver === null) {
                return;
            }

            $message = $resolver->resolve('order_new', $this->orderLocale($full), [
                'customer_name' => OrderEvents::customerName($billing, 'address_firstname', 'address_lastname'),
                'order_id'      => $this->orderNumber($full),
                'order_total'   => $this->orderTotal($full),
                'shop_name'     => (string) Factory::getApplication()->get('sitename', 'Our Shop'),
            ]);

            $this->send($settings, $phone, $message);
        } catch (\Throwable $e) {
            // Never break HikaShop order placement.
        }
    }

    public function onAfterOrderUpdate(Event $event): void
    {
        try {
            $order = $event->getArguments()[0] ?? null;

            if (!is_object($order)) {
                return;
            }

            $newStatus = strtolower(trim((string) ($order->order_status ?? '')));
            $oldStatus = strtolower(trim((string) ($order->old->order_status ?? '')));

            // An empty status means the update did not change it.
            if ($newStatus === '' || $newStatus === $oldStatus) {
                return;
            }

            if (isset($order->order_type) && $order->order_type !== 'sale') {
                return;
            }

            $settings = $this->getSettingsService();

            if ($settings === null || !$settings->isGatewayReady()) {
                return;
            }

            if ($settings->get('integration_hikashop_enabled', '0') !== '1'
                || $settings->get('integration_hikashop_order_status_enabled', '0') !== '1'
                || $settings->get('integration_hikashop_notify_customer', '1') !== '1') {
                return;
            }

            // Default selection applies until the admin saves the Integrations tab.
            $selected = (string) $settings->get('integration_hikashop_statuses', 'confirmed,shipped,cancelled,refunded');

            if (!OrderEvents::isSelected($newStatus, $selected)) {
                return;
            }

            // A status change often carries only order_id and order_status, so load the full order.
            $full    = $this->loadOrder($order);
            $billing = $full->billing_address ?? null;
            $phone   = $this->normalizedPhone($settings, $billing);

            if ($phone === '') {
                return;
            }

            $resolver = $this->getTemplateResolver();

            if ($resolver === null) {
                return;
            }

            $locale       = $this->orderLocale($full);
            $placeholders = [
                'customer_name' => OrderEvents::customerName($billing, 'address_firstname', 'address_lastname'),
                'order_id'      => $this->orderNumber($full),
                'order_status'  => $newStatus,
                'shop_name'     => (string) Factory::getApplication()->get('sitename', 'Our Shop'),
            ];

            $message = OrderEvents::firstMessage(
                static fn (string $key): string => $resolver->resolve($key, $locale, $placeholders),
                OrderEvents::templateKeys('hikashop', $newStatus)
            );

            $this->send($settings, $phone, $message);
        } catch (\Throwable $e) {
            // Never break HikaShop order management.
        }
    }

    /**
     * SMS the admin numbers (admin_phone setting) about a new order, if "Notify Admin" is on.
     */
    private function notifyAdminNewOrder(SettingsService $settings, object $order): void
    {
        try {
            if ($settings->get('integration_hikashop_notify_admin', '0') !== '1') {
                return;
            }

            $sms = SmsService::fromJoomla();

            if ($sms === null) {
                return;
            }

            $billing = $order->billing_address ?? null;

            $sms->notifyAdmins(
                'admin_order_new',
                (string) Factory::getLanguage()->getTag(),
                [
                    'customer_name' => OrderEvents::customerName($billing, 'address_firstname', 'address_lastname', ''),
                    'order_id'      => $this->orderNumber($order),
                    'order_total'   => $this->orderTotal($order),
                    'shop_name'     => (string) Factory::getApplication()->get('sitename', ''),
                ],
                'New order #{order_id} ({order_total}) from {customer_name} at {shop_name}.'
            );
        } catch (\Throwable $e) {
            // Never break HikaShop order handling.
        }
    }

    /**
     * The event order can be partial. Load the full order (with addresses) when the billing address is missing.
     */
    private function loadOrder(object $order): object
    {
        if (!empty($order->billing_address) && !empty($order->order_number)) {
            return $order;
        }

        try {
            if (empty($order->order_id) || !function_exists('hikashop_get')) {
                return $order;
            }

            $full = hikashop_get('class.order')->loadFullOrder((int) $order->order_id, true, false);

            return is_object($full) ? $full : $order;
        } catch (\Throwable $e) {
            return $order;
        }
    }

    /**
     * Customer phone from the billing address, normalized. '' when there is none.
     */
    private function normalizedPhone(SettingsService $settings, mixed $billing): string
    {
        $raw = OrderEvents::phone(is_object($billing) || is_array($billing) ? $billing : null, 'address_telephone', 'address_telephone2');

        if ($raw === '') {
            return '';
        }

        $client = $this->getApiClient($settings);

        return $client === null ? '' : (string) $client->normalize($raw);
    }

    /**
     * The order number the customer sees (falls back to the id).
     */
    private function orderNumber(object $order): string
    {
        return (string) (!empty($order->order_number) ? $order->order_number : ($order->order_id ?? ''));
    }

    private function orderTotal(object $order): string
    {
        $price = $order->order_full_price ?? '';

        if ($price === '' || !is_numeric($price)) {
            return '';
        }

        try {
            if (!empty($order->order_currency_id) && function_exists('hikashop_get')) {
                $text = hikashop_get('class.currency')->format((float) $price, (int) $order->order_currency_id);

                // The formatted price is HTML; the SMS needs plain text.
                return trim(html_entity_decode(strip_tags((string) $text), ENT_QUOTES, 'UTF-8'));
            }
        } catch (\Throwable $e) {
            // Fall through to the plain number.
        }

        return number_format((float) $price, 3, '.', '');
    }

    private function orderLocale(object $order): string
    {
        return !empty($order->order_lang) ? (string) $order->order_lang : (string) Factory::getLanguage()->getTag();
    }

    private function send(SettingsService $settings, string $phone, string $message): void
    {
        if ($message === '') {
            return;
        }

        $client = $this->getApiClient($settings);

        if ($client === null) {
            return;
        }

        // sender_id is seeded as '' on install, so the get() default alone never applies.
        $sender = $settings->get('sender_id', 'KWT-SMS') ?: 'KWT-SMS';

        $client->send([$phone], $message, $sender, $settings, null, 'customer');
    }

    private function getApiClient(SettingsService $settings): ?KwtSmsApiClient
    {
        $credentials = $settings->getCredentials();

        if (empty($credentials['username'])) {
            return null;
        }

        return new KwtSmsApiClient($credentials['username'], $credentials['password']);
    }

    private function getSettingsService(): ?SettingsService
    {
        try {
            return Factory::getContainer()->get(SettingsService::class);
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function getTemplateResolver(): ?TemplateResolver
    {
        try {
            return Factory::getContainer()->get(TemplateResolver::class);
        } catch (\Throwable $e) {
            return null;
        }
    }
}
