<?php

declare(strict_types=1);

namespace StephanVits\JobSync\Command;

use StephanVits\JobSync\Service\JobImportService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'jobsync:import',
    description: 'Imports external job offers into a given storage folder PID.',
)]
final class ImportJobsCommand extends Command
{
    public function __construct(
        private readonly JobImportService $importService,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('pid', InputArgument::REQUIRED, 'Storage folder UID (PID) where jobs will be saved')
            ->addOption('limit', 'l', InputOption::VALUE_OPTIONAL, 'Maximum number of jobs to fetch', 15);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $pid = (int)$input->getArgument('pid');
        $limit = (int)$input->getOption('limit');

        if ($pid <= 0) {
            $io->error('Please provide a valid positive storage PID.');
            return Command::INVALID;
        }

        try {
            $result = $this->importService->import($pid, $limit);
            $io->success(sprintf(
                'Sync completed for PID %d: %d imported, %d updated.',
                $pid,
                $result['imported'],
                $result['updated']
            ));
            return Command::SUCCESS;
        } catch (\Throwable $e) {
            $io->error('Import failed: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}

