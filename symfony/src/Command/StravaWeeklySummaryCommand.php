<?php

namespace App\Command;

use App\Service\TrainingSummaryBuilder;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:strava:weekly-summary',
    description: 'Generate Strava weekly summary',
)]
class StravaWeeklySummaryCommand extends Command
{
    public function __construct(
        private readonly TrainingSummaryBuilder $trainingSummaryBuilder,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $summary = $this->trainingSummaryBuilder->build();

        $json = json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        $exportDir = dirname(__DIR__, 2).'/var/export';

        if (!is_dir($exportDir)) {
            mkdir($exportDir, 0775, true);
        }

        $now = new \DateTimeImmutable('now', new \DateTimeZone('Europe/Paris'));
        $filePath = $exportDir.'/training-summary-'.$now->format('Y-m-d').'.json';

        file_put_contents($filePath, $json);

        $output->writeln($json);
        $output->writeln('');
        $output->writeln('Fichier généré : '.$filePath);

        return Command::SUCCESS;
    }
}
