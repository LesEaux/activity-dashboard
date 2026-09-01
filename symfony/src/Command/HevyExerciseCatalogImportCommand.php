<?php

namespace App\Command;

use App\Service\HevyExerciseCatalogImportService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:hevy:sync-exercises',
    description: 'Synchronise le catalogue détaillé des exercices Hevy.',
)]
final class HevyExerciseCatalogImportCommand extends Command
{
    public function __construct(private readonly HevyExerciseCatalogImportService $importService)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $count = $this->importService->import();
        $io->success(sprintf('%d exercices Hevy synchronisés.', $count));

        return Command::SUCCESS;
    }
}
