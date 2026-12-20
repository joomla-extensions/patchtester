<?php

/**
 * Patch testing component for the Joomla! CMS
 *
 * @copyright  Copyright (C) 2026 Open Source Matters, Inc. All rights reserved.
 * @license    GNU General Public License version 2 or later
 */

namespace Joomla\Plugin\Console\Patchtester\Command;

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
        $this->setDescription('Display the value of a Patch Tester option');
        $this->addArgument('option', InputArgument::REQUIRED, 'Name of the option');
        $this->addOption('reveal', null, InputOption::VALUE_NONE, 'Display the token instead of masking it');
        $this->setHelp(
            "The <info>%command.name%</info> command displays the value of a Patch Tester option\n"
            . "Usage: <info>php %command.full_name% <option></info>\n"
            . "The token is masked, use the <info>--reveal</info> option to display it"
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
            $io->error(\sprintf('Unknown option "%s". Available options: %s', $name, implode(', ', array_keys($options))));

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
