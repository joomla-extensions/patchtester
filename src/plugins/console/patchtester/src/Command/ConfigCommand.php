<?php

/**
 * Patch testing component for the Joomla! CMS
 *
 * @copyright  Copyright (C) 2026 Open Source Matters, Inc. All rights reserved.
 * @license    GNU General Public License version 2 or later
 */

namespace Joomla\Plugin\Console\Patchtester\Command;

use Joomla\CMS\Language\Text;
use Joomla\Console\Command\AbstractCommand;
use Joomla\Plugin\Console\Patchtester\Options;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Console command to list the options of the patch tester
 *
 * @since  __DEPLOY_VERSION__
 */
class ConfigCommand extends AbstractCommand
{
    /**
     * The default command name
     *
     * @var    string
     * @since  __DEPLOY_VERSION__
     */
    protected static $defaultName = 'patchtester:config';

    /**
     * Constructor.
     *
     * @param   Options  $options  The options of the patch tester.
     *
     * @since   __DEPLOY_VERSION__
     */
    public function __construct(private Options $options)
    {
        parent::__construct();
    }

    /**
     * Configure the command.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    protected function configure(): void
    {
        $this->setDescription(Text::_('PLG_CONSOLE_PATCHTESTER_COMMAND_CONFIG_DESC'));
        $this->setHelp(
            Text::_('PLG_CONSOLE_PATCHTESTER_COMMAND_CONFIG_HELP') . "\n"
            . Text::_('PLG_CONSOLE_PATCHTESTER_COMMAND_CONFIG_HELP_USAGE')
        );
    }

    /**
     * Execute the command.
     *
     * @param   InputInterface   $input   The input to inject into the command.
     * @param   OutputInterface  $output  The output to inject into the command.
     *
     * @return  integer  The command exit code
     *
     * @since   __DEPLOY_VERSION__
     */
    protected function doExecute(InputInterface $input, OutputInterface $output): int
    {
        $io   = new SymfonyStyle($input, $output);
        $rows = [];

        foreach ($this->options->getAll() as $name => $value) {
            // Do not expose the token in e.g. the log of a build server
            $rows[] = [$name, $name === 'gh_token' && $value !== '' ? '********' : $value];
        }

        $io->title(Text::_('PLG_CONSOLE_PATCHTESTER_COMMAND_CONFIG_TITLE'));
        $io->table([Text::_('PLG_CONSOLE_PATCHTESTER_HEADING_OPTION'), Text::_('PLG_CONSOLE_PATCHTESTER_HEADING_VALUE')], $rows);

        return 0;
    }
}
