<?php

/**
 * Patch testing component for the Joomla! CMS
 *
 * @copyright  Copyright (C) 2026 Open Source Matters, Inc. All rights reserved.
 * @license    GNU General Public License version 2 or later
 */

namespace Joomla\Plugin\Console\Patchtester;

use Joomla\CMS\Cache\CacheControllerFactoryInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Table\Extension;
use Joomla\Database\DatabaseInterface;
use Joomla\Registry\Registry;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Reads and stores the options of the patch tester component
 *
 * @since  __DEPLOY_VERSION__
 */
class Options
{
    /**
     * Constructor.
     *
     * @param   DatabaseInterface  $db  The database driver.
     *
     * @since   __DEPLOY_VERSION__
     */
    public function __construct(private DatabaseInterface $db)
    {
    }

    /**
     * Get all options with their current value, or the default if an option has not been saved yet
     *
     * @return  array  The values indexed by the name of the option.
     *
     * @since   __DEPLOY_VERSION__
     */
    public function getAll(): array
    {
        $params = new Registry($this->loadExtension()->params);
        $values = [];

        foreach ($this->getFields() as $name => $field) {
            $values[$name] = (string) $params->get($name, (string) $field['default']);
        }

        return $values;
    }

    /**
     * Set the value of an option
     *
     * @param   string  $name   The name of the option.
     * @param   string  $value  The new value.
     *
     * @return  void
     *
     * @throws  \InvalidArgumentException  If the option or the value is not valid.
     * @throws  \RuntimeException  If the options could not be saved.
     * @since   __DEPLOY_VERSION__
     */
    public function set(string $name, string $value): void
    {
        $fields = $this->getFields();

        if (!isset($fields[$name])) {
            throw new \InvalidArgumentException(
                Text::sprintf('PLG_CONSOLE_PATCHTESTER_ERROR_UNKNOWN_OPTION', $name, implode(', ', array_keys($fields)))
            );
        }

        $allowed = [];

        foreach ($fields[$name]->option as $option) {
            $allowed[] = (string) $option['value'];
        }

        if ($allowed && !\in_array($value, $allowed, true)) {
            throw new \InvalidArgumentException(
                Text::sprintf('PLG_CONSOLE_PATCHTESTER_ERROR_INVALID_VALUE', $value, $name, implode('", "', $allowed))
            );
        }

        $extension = $this->loadExtension();
        $params    = new Registry($extension->params);
        $params->set($name, $value);

        // The options form fills in the organisation and repository when one of the predefined repositories is selected
        if ($name === 'repository' && str_contains($value, ':')) {
            [$org, $repo] = explode(':', $value, 2);
            $params->set('org', $org);
            $params->set('repo', $repo);
        }

        $extension->params = (string) $params;

        if (!$extension->store()) {
            throw new \RuntimeException(Text::_('PLG_CONSOLE_PATCHTESTER_ERROR_SAVE_FAILED'));
        }

        // The component parameters are cached in this group
        Factory::getContainer()->get(CacheControllerFactoryInterface::class)
            ->createCacheController('callback', ['defaultgroup' => '_system'])
            ->clean();
    }

    /**
     * Get the fields from the configuration of the component
     *
     * @return  \SimpleXMLElement[]  The fields indexed by name.
     *
     * @throws  \RuntimeException
     * @since   __DEPLOY_VERSION__
     */
    private function getFields(): array
    {
        $xml = simplexml_load_file(JPATH_ADMINISTRATOR . '/components/com_patchtester/config.xml');

        if ($xml === false) {
            throw new \RuntimeException(Text::_('PLG_CONSOLE_PATCHTESTER_ERROR_CONFIG_UNREADABLE'));
        }

        $fields = [];

        // The permissions are not stored in the component parameters
        foreach ($xml->xpath('//field[not(@type="rules")]') as $field) {
            $fields[(string) $field['name']] = $field;
        }

        return $fields;
    }

    /**
     * Load the extension record of the component
     *
     * @return  Extension
     *
     * @throws  \RuntimeException
     * @since   __DEPLOY_VERSION__
     */
    private function loadExtension(): Extension
    {
        $extension = new Extension($this->db);

        if (!$extension->load(['type' => 'component', 'element' => 'com_patchtester'])) {
            throw new \RuntimeException(Text::_('PLG_CONSOLE_PATCHTESTER_ERROR_NOT_INSTALLED'));
        }

        return $extension;
    }
}
