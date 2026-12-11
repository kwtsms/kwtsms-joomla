<?php
/**
 * @package     kwtSMS for Joomla
 * @copyright   Copyright (C) 2025 kwtSMS. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace KwtSMS\Component\Kwtsms\Administrator\Service;

defined('_JEXEC') or die;

/**
 * Pure helpers shared by the VirtueMart and HikaShop plugins: which template an order status uses and
 * how to read the customer phone and name from a shop address. No database, no Joomla calls.
 */
final class OrderEvents
{
    public const GENERIC_TEMPLATE = 'order_status_update';

    /** Status codes that have their own template, per shop. */
    private const DEDICATED = [
        'vm'       => ['S' => 'order_shipped', 'X' => 'order_cancelled', 'R' => 'order_refunded'],
        'hikashop' => ['shipped' => 'order_shipped', 'cancelled' => 'order_cancelled', 'refunded' => 'order_refunded'],
    ];

    /**
     * Template keys to try for a new status, best first. The generic one is always last, so a missing or
     * disabled dedicated template falls back to it.
     *
     * @return string[]
     */
    public static function templateKeys(string $shop, string $status): array
    {
        $status = trim($status);
        // VirtueMart codes are upper case, HikaShop names are lower case.
        $status = $shop === 'vm' ? strtoupper($status) : strtolower($status);

        $dedicated = self::DEDICATED[$shop][$status] ?? null;

        return $dedicated === null ? [self::GENERIC_TEMPLATE] : [$dedicated, self::GENERIC_TEMPLATE];
    }

    /**
     * Resolve the first template of the list that gives a non-empty message.
     *
     * @param callable(string): string $resolve template key => message ('' when missing or disabled)
     * @param string[]                 $keys
     */
    public static function firstMessage(callable $resolve, array $keys): string
    {
        foreach ($keys as $key) {
            $message = (string) $resolve($key);

            if (trim($message) !== '') {
                return $message;
            }
        }

        return '';
    }

    /**
     * First non-empty value among the given fields of an address (object or array). '' when none.
     *
     * @param object|array<string, mixed>|null $address
     */
    public static function phone(object|array|null $address, string ...$fields): string
    {
        foreach ($fields as $field) {
            $value = self::field($address, $field);

            if ($value !== '') {
                return $value;
            }
        }

        return '';
    }

    /**
     * "First Last" from an address, or the fallback when both are empty.
     *
     * @param object|array<string, mixed>|null $address
     */
    public static function customerName(object|array|null $address, string $firstField, string $lastField, string $fallback = 'Customer'): string
    {
        $name = trim(self::field($address, $firstField) . ' ' . self::field($address, $lastField));

        return $name !== '' ? $name : $fallback;
    }

    /**
     * Whether a status is in the admin's comma separated selection.
     */
    public static function isSelected(string $status, string $selectedCsv): bool
    {
        $status = strtolower(trim($status));

        if ($status === '') {
            return false;
        }

        foreach (explode(',', strtolower($selectedCsv)) as $item) {
            if (trim($item) === $status) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param object|array<string, mixed>|null $address
     */
    private static function field(object|array|null $address, string $field): string
    {
        if ($address === null) {
            return '';
        }

        $value = is_array($address) ? ($address[$field] ?? '') : ($address->$field ?? '');

        return is_scalar($value) ? trim((string) $value) : '';
    }
}
