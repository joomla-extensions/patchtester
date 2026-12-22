<?php

/**
 * Patch testing component for the Joomla! CMS
 *
 * @copyright  Copyright (C) 2011 - 2012 Ian MacLennan, Copyright (C) 2013 - 2018 Open Source Matters, Inc. All rights reserved.
 * @license    GNU General Public License version 2 or later
 */

namespace Joomla\Component\Patchtester\Administrator\Helper;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\Component\Patchtester\Administrator\GitHub\GitHub;
use Joomla\Registry\Registry;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Helper class for the patch tester component
 *
 * @since  2.0
 */
abstract class Helper
{
    /**
     * Initializes the GitHub object
     *
     * @return  GitHub
     *
     * @throws \Exception
     * @since   2.0
     */
    public static function initializeGithub()
    {
        $params  = ComponentHelper::getParams('com_patchtester');
        $options = new Registry();
        // Set a user agent for the request
        $options->set('userAgent', 'PatchTester/4.0');
        // Set the default timeout to 120 seconds
        $options->set('timeout', 120);
        // Set the API URL
        $options->set('api.url', 'https://api.github.com');
        // If an API token is set in the params, use it for authentication
        if ($params->get('gh_token', '')) {
            $options->set('headers', ['Authorization' => 'token ' . $params->get('gh_token', '')]);
        } else {
            // Display a message about the lowered API limit without credentials
            Factory::getApplication()->enqueueMessage(Text::_('COM_PATCHTESTER_NO_CREDENTIALS'), 'notice');
        }

        return new GitHub(static::addProxyOptions($options));
    }

    /**
     * Add the proxy settings of the site to the options of an HTTP client
     *
     * The HTTP client of the framework does not read the proxy settings of the global configuration, so they are
     * passed to the cURL transport.
     *
     * @param   Registry  $options  The options of the HTTP client.
     *
     * @return  Registry  The options, with the proxy settings if a proxy is enabled.
     *
     * @since   __DEPLOY_VERSION__
     */
    public static function addProxyOptions(Registry $options): Registry
    {
        $app = Factory::getApplication();

        if (!$app->get('proxy_enable') || !\extension_loaded('curl')) {
            return $options;
        }

        $curlOptions = [\CURLOPT_PROXY => $app->get('proxy_host') . ':' . $app->get('proxy_port')];

        if ($user = $app->get('proxy_user')) {
            $curlOptions[\CURLOPT_PROXYUSERPWD] = $user . ':' . $app->get('proxy_pass');
        }

        $options->set('transport.curl', $curlOptions);

        return $options;
    }

    /**
     * Get a readable text color for a label.
     *
     * Uses the perceived lightness of the background color and the same threshold as GitHub, so labels look like
     * they do on GitHub: dark text on light colors and white text on dark colors.
     *
     * @param   string  $color  The background color of the label, as GitHub gives it, for example 50fdda.
     *
     * @return  string  The text color, 000000 or FFFFFF.
     *
     * @since   __DEPLOY_VERSION__
     */
    public static function getLabelTextColor(string $color): string
    {
        $color = ltrim($color, '#');

        if (\strlen($color) === 3) {
            $color = $color[0] . $color[0] . $color[1] . $color[1] . $color[2] . $color[2];
        }

        if (!preg_match('/^[0-9a-f]{6}$/i', $color)) {
            return 'FFFFFF';
        }

        [$red, $green, $blue] = array_map('hexdec', str_split($color, 2));

        $lightness = ($red * 0.2126 + $green * 0.7152 + $blue * 0.0722) / 255;

        return $lightness > 0.453 ? '000000' : 'FFFFFF';
    }
}
