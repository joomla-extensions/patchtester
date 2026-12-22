<?php

/**
 * Patch testing component for the Joomla! CMS
 *
 * @copyright  Copyright (C) 2026 Open Source Matters, Inc. All rights reserved.
 * @license    GNU General Public License version 2 or later
 */

namespace Joomla\Plugin\Console\Patchtester\Extension;

use Joomla\Application\ApplicationEvents;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Event\SubscriberInterface;
use Joomla\Plugin\Console\Patchtester\Command\ConfigCommand;
use Joomla\Plugin\Console\Patchtester\Command\ConfigGetCommand;
use Joomla\Plugin\Console\Patchtester\Command\ConfigSetCommand;
use Joomla\Plugin\Console\Patchtester\Options;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Plugin to add the patch tester commands to the Joomla CLI
 *
 * @since  __DEPLOY_VERSION__
 */
final class Patchtester extends CMSPlugin implements SubscriberInterface
{
    use DatabaseAwareTrait;

    /**
     * Returns an array of events this subscriber will listen to.
     *
     * @return  array
     *
     * @since   __DEPLOY_VERSION__
     */
    public static function getSubscribedEvents(): array
    {
        return [ApplicationEvents::BEFORE_EXECUTE => 'registerCommands'];
    }

    /**
     * Register the commands
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    public function registerCommands(): void
    {
        if (!ComponentHelper::isEnabled('com_patchtester')) {
            return;
        }

        // The commands use the language strings of the plugin
        $this->loadLanguage();

        $options = new Options($this->getDatabase());

        $this->getApplication()->addCommand(new ConfigCommand($options));
        $this->getApplication()->addCommand(new ConfigGetCommand($options));
        $this->getApplication()->addCommand(new ConfigSetCommand($options));
    }
}
