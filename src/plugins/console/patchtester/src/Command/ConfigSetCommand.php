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
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Console command to set the value of an option of the patch tester
 *
 * @since  __DEPLOY_VERSION__
 */
class ConfigSetCommand extends AbstractCommand
{
    /**
     * The default command name
     *
     * @var    string
     * @since  __DEPLOY_VERSION__
     */
    protected static $defaultName = 'patchtester:config:set';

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
        $this->setDescription('Set the value of a Patch Tester option');
        $this->addArgument('option', InputArgument::REQUIRED, 'Name of the option');
        $this->addArgument('value', InputArgument::OPTIONAL, 'Value of the option, you are asked for it when omitted');
        $this->setHelp(
            "The <info>%command.name%</info> command sets the value of a Patch Tester option\n"
            . "Usage: <info>php %command.full_name% <option> <value></info>\n"
            . "Example: <info>php %command.full_name% gh_token</info> asks for the GitHub token without displaying it"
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
        $io    = new SymfonyStyle($input, $output);
        $name  = $input->getArgument('option');
        $value = $input->getArgument('value');

        if ($value === null) {
            if (!$input->isInteractive()) {
                $io->error('The value is missing.');

                return 1;
            }

            $question = \sprintf('Value for "%s"', $name);
            $value    = (string) ($name === 'gh_token' ? $io->askHidden($question) : $io->ask($question));
        }

        try {
            $this->options->set($name, $value);
        } catch (\InvalidArgumentException | \RuntimeException $exception) {
            $io->error($exception->getMessage());

            return 1;
        }

        $io->success(\sprintf('Option "%s" has been saved.', $name));

        return 0;
    }
}
