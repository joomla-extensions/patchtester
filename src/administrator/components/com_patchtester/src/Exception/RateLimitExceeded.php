<?php

/**
 * Patch testing component for the Joomla! CMS
 *
 * @copyright  Copyright (C) 2026 Open Source Matters, Inc. All rights reserved.
 * @license    GNU General Public License version 2 or later
 */

namespace Joomla\Component\Patchtester\Administrator\Exception;

/**
 * Exception for a request which GitHub refused because of the rate limit
 *
 * @since  __DEPLOY_VERSION__
 */
class RateLimitExceeded extends UnexpectedResponse
{
}
