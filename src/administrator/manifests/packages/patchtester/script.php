<?php

/**
 * Patch testing component for the Joomla! CMS
 *
 * @copyright  Copyright (C) 2011 - 2012 Ian MacLennan, Copyright (C) 2013 - 2018 Open Source Matters, Inc. All rights reserved.
 * @license    GNU General Public License version 2 or later
 */

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\Adapter\PackageAdapter;
use Joomla\CMS\Installer\InstallerScript;
use Joomla\CMS\Table\Extension;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;

// The minimum Joomla version, keep it the same in the install scripts of the package and the component
\defined('PATCHTESTER_MINIMUM_JOOMLA') or \define('PATCHTESTER_MINIMUM_JOOMLA', '5.0');
// phpcs:enable PSR1.Files.SideEffects

/**
 * Installation class to perform additional changes during install/update of the package
 *
 * @since  __DEPLOY_VERSION__
 */
class Pkg_PatchtesterInstallerScript extends InstallerScript
{
    /**
     * Whether the console plugin was installed before this installation
     *
     * @var    boolean
     * @since  __DEPLOY_VERSION__
     */
    private bool $hadConsolePlugin = false;

    /**
     * Extension script constructor.
     *
     * @since   __DEPLOY_VERSION__
     */
    public function __construct()
    {
        $this->minimumJoomla = PATCHTESTER_MINIMUM_JOOMLA;
        $this->minimumPhp    = JOOMLA_MINIMUM_PHP;
    }

    /**
     * Function to perform checks and changes before the installation
     *
     * @param   string          $type    The action being performed
     * @param   PackageAdapter  $parent  The class calling this method
     *
     * @return  boolean  True to continue the installation
     *
     * @since   __DEPLOY_VERSION__
     */
    public function preflight($type, $parent)
    {
        if (!parent::preflight($type, $parent)) {
            return false;
        }

        $this->hadConsolePlugin = (bool) $this->loadConsolePlugin()->extension_id;

        return true;
    }

    /**
     * Function to perform changes during postflight
     *
     * @param   string          $type    The action being performed
     * @param   PackageAdapter  $parent  The class calling this method
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    public function postflight(string $type, PackageAdapter $parent): void
    {
        if ($type !== 'install' && $type !== 'update') {
            return;
        }

        $this->removeComponentUpdateSites();
        $this->enableConsolePlugin();
    }

    /**
     * Enable the console plugin when it is installed for the first time.
     *
     * Plugins are installed disabled. On an update the plugin is left as it is, to respect the choice of the user.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    private function enableConsolePlugin(): void
    {
        if ($this->hadConsolePlugin) {
            return;
        }

        $plugin = $this->loadConsolePlugin();

        if ($plugin->extension_id && !$plugin->enabled) {
            $plugin->enabled = 1;
            $plugin->store();
        }
    }

    /**
     * Load the extension record of the console plugin
     *
     * @return  Extension  The extension record, this is empty if the plugin is not installed
     *
     * @since   __DEPLOY_VERSION__
     */
    private function loadConsolePlugin(): Extension
    {
        $plugin = new Extension(Factory::getContainer()->get(DatabaseInterface::class));
        $plugin->load(['type' => 'plugin', 'folder' => 'console', 'element' => 'patchtester']);

        return $plugin;
    }

    /**
     * Remove the update sites of the component, updates are now provided for the package.
     *
     * Before version __DEPLOY_VERSION__ the component was installed on its own and had its own update site.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    private function removeComponentUpdateSites(): void
    {
        $db    = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select($db->quoteName('extension_id'))
            ->from($db->quoteName('#__extensions'))
            ->where($db->quoteName('type') . ' = ' . $db->quote('component'))
            ->where($db->quoteName('element') . ' = ' . $db->quote('com_patchtester'));

        $componentId = (int) $db->setQuery($query)->loadResult();

        if (!$componentId) {
            return;
        }

        $query = $db->getQuery(true)
            ->select($db->quoteName('update_site_id'))
            ->from($db->quoteName('#__update_sites_extensions'))
            ->where($db->quoteName('extension_id') . ' = :extensionId')
            ->bind(':extensionId', $componentId, ParameterType::INTEGER);

        $updateSiteIds = array_map('intval', $db->setQuery($query)->loadColumn());

        if (!$updateSiteIds) {
            return;
        }

        foreach (['#__update_sites_extensions', '#__updates'] as $table) {
            $query = $db->getQuery(true)
                ->delete($db->quoteName($table))
                ->where($db->quoteName('extension_id') . ' = :extensionId')
                ->bind(':extensionId', $componentId, ParameterType::INTEGER);

            $db->setQuery($query)->execute();
        }

        // Only remove the update sites which are not used by another extension
        $query = $db->getQuery(true)
            ->select($db->quoteName('update_site_id'))
            ->from($db->quoteName('#__update_sites_extensions'))
            ->whereIn($db->quoteName('update_site_id'), $updateSiteIds);

        $unusedSiteIds = array_diff($updateSiteIds, array_map('intval', $db->setQuery($query)->loadColumn()));

        if (!$unusedSiteIds) {
            return;
        }

        foreach (['#__updates', '#__update_sites'] as $table) {
            $query = $db->getQuery(true)
                ->delete($db->quoteName($table))
                ->whereIn($db->quoteName('update_site_id'), $unusedSiteIds);

            $db->setQuery($query)->execute();
        }
    }
}
