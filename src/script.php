<?php
/**
 * FILE:      src/script.php
 * CREATED:   2026-12-03 19:54 +03
 * TASK:      #1957
 * AUTHOR:    kwtSMS integration
 * WHAT:      Package install script: turns on the kwtSMS system, task and VirtueMart plugins on a first install.
 * WHY:       Joomla installs package plugins disabled, so the welcome SMS, admin alerts, daily sync and order SMS
 *            did nothing until the admin found and enabled each plugin. Updates keep the admin's choice.
 * USAGE:     Run by the Joomla installer (scriptfile in pkg_kwtsms.xml).
 * DEPENDS:   Joomla 4.2+.
 *
 * @package     kwtSMS for Joomla
 * @copyright   Copyright (C) 2025 kwtSMS. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;

class Pkg_KwtsmsInstallerScript
{
    public function postflight(string $type, $parent): void
    {
        if ($type !== 'install') {
            return;
        }

        $db      = Factory::getContainer()->get(DatabaseInterface::class);
        $folders = ['system', 'task', 'vmcustom'];

        // The HikaShop plugin is turned on only on a site that has HikaShop.
        $hikashop = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName('#__extensions'))
            ->where($db->quoteName('type') . ' = ' . $db->quote('component'))
            ->where($db->quoteName('element') . ' = ' . $db->quote('com_hikashop'));

        if ((int) $db->setQuery($hikashop)->loadResult() > 0) {
            $folders[] = 'hikashop';
        }

        $query = $db->getQuery(true)
            ->update($db->quoteName('#__extensions'))
            ->set($db->quoteName('enabled') . ' = 1')
            ->where($db->quoteName('type') . ' = ' . $db->quote('plugin'))
            ->where($db->quoteName('element') . ' = ' . $db->quote('kwtsms'))
            ->whereIn($db->quoteName('folder'), $folders, \Joomla\Database\ParameterType::STRING);
        $db->setQuery($query)->execute();
    }
}
