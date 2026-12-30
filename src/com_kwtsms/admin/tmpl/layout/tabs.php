<?php
/**
 * @package     kwtSMS for Joomla
 * @copyright   Copyright (C) 2025 kwtSMS. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\Database\DatabaseInterface;
use KwtSMS\Component\Kwtsms\Administrator\Service\SettingsService;

// Determine active view from URL
$currentView = Factory::getApplication()->input->getCmd('view', 'dashboard');

try {
    $loginRefused = (new SettingsService(Factory::getContainer()->get(DatabaseInterface::class), Factory::getApplication()->get('secret', '')))->loginRefused();
} catch (\Throwable $e) {
    $loginRefused = false;
}

$tabs = [
    'dashboard'    => Text::_('COM_KWTSMS_DASHBOARD'),
    'settings'     => Text::_('COM_KWTSMS_SETTINGS'),
    'templates'    => Text::_('COM_KWTSMS_TEMPLATES'),
    'integrations' => Text::_('COM_KWTSMS_INTEGRATIONS'),
    'logs'         => Text::_('COM_KWTSMS_LOGS'),
    'help'         => Text::_('COM_KWTSMS_HELP'),
];
?>
<div class="kwtsms-tabs mb-3">
    <ul class="nav nav-tabs" role="tablist">
        <?php foreach ($tabs as $view => $label) : ?>
            <?php $isActive = ($currentView === $view); ?>
            <li class="nav-item" role="presentation">
                <a class="nav-link<?php echo $isActive ? ' active' : ''; ?>"
                   href="<?php echo Route::_('index.php?option=com_kwtsms&view=' . $view); ?>"
                   role="tab">
                    <?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>
                </a>
            </li>
        <?php endforeach; ?>
        <li class="nav-item ms-auto" role="presentation">
            <a class="nav-link text-muted" href="https://www.kwtsms.com/login/" target="_blank" rel="noopener noreferrer">
                kwtSMS Dashboard &#8599;
            </a>
        </li>
    </ul>
</div>
<?php if ($loginRefused) : ?>
<div id="kwtsms-login-refused" class="alert alert-danger" role="alert">
    <?php echo Text::_('COM_KWTSMS_LOGIN_REFUSED'); ?>
    <a href="<?php echo Route::_('index.php?option=com_kwtsms&view=settings'); ?>"><?php echo Text::_('COM_KWTSMS_SETTINGS'); ?></a>
</div>
<?php endif; ?>
