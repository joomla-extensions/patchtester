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
        if ($type === 'install' || $type === 'update') {
            $this->removeComponentUpdateSites();
        }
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
