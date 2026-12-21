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
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Console command to display the value of an option of the patch tester
 *
 * @since  __DEPLOY_VERSION__
 */
class ConfigGetCommand extends AbstractCommand
{
    /**
     * The default command name
     *
     * @var    string
     * @since  __DEPLOY_VERSION__
     */
    protected static $defaultName = 'patchtester:config:get';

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
        $this->setDescription(Text::_('PLG_CONSOLE_PATCHTESTER_COMMAND_CONFIG_GET_DESC'));
        $this->addArgument('option', InputArgument::REQUIRED, Text::_('PLG_CONSOLE_PATCHTESTER_ARGUMENT_OPTION'));
        $this->addOption('reveal', null, InputOption::VALUE_NONE, Text::_('PLG_CONSOLE_PATCHTESTER_OPTION_REVEAL'));
        $this->setHelp(
            Text::_('PLG_CONSOLE_PATCHTESTER_COMMAND_CONFIG_GET_HELP') . "\n"
            . Text::_('PLG_CONSOLE_PATCHTESTER_COMMAND_CONFIG_GET_HELP_USAGE') . "\n"
            . Text::_('PLG_CONSOLE_PATCHTESTER_COMMAND_CONFIG_GET_HELP_REVEAL')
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
        $io      = new SymfonyStyle($input, $output);
        $name    = $input->getArgument('option');
        $options = $this->options->getAll();

        if (!isset($options[$name])) {
            $io->error(Text::sprintf('PLG_CONSOLE_PATCHTESTER_ERROR_UNKNOWN_OPTION', $name, implode(', ', array_keys($options))));

            return 1;
        }

        $value = $options[$name];

        // Do not expose the token in e.g. the log of a build server, unless explicitly requested
        if ($name === 'gh_token' && $value !== '' && !$input->getOption('reveal')) {
            $value = '********';
        }

        $io->writeln($value, OutputInterface::OUTPUT_RAW);

        return 0;
    }
}
