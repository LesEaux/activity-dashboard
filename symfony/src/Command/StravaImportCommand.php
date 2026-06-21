<?php

namespace App\Command;

use App\Entity\Activity;
use App\Repository\ActivityRepository;
use App\Service\StravaApiClient;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:strava:import',
    description: 'Import Strava activities into database',
)]
class StravaImportCommand extends Command
{
    public function __construct(
        private readonly StravaApiClient $stravaApiClient,
        private readonly ActivityRepository $activityRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $activities = $this->stravaApiClient->getActivities(100);

        $created = 0;
        $updated = 0;

        foreach ($activities as $activityData) {
            $stravaId = (string) $activityData['id'];

            $activity = $this->activityRepository->findOneBy([
                'stravaId' => $stravaId,
            ]);

            if (!$activity) {
                $activity = new Activity();
                $activity->setStravaId($stravaId);
                $created++;
            } else {
                $updated++;
            }

            $activity
                ->setName($activityData['name'] ?? '')
                ->setSportType($activityData['sport_type'] ?? '')
                ->setDeviceName($activityData['device_name'] ?? null)
                ->setStartDate(new \DateTimeImmutable($activityData['start_date_local']))
                ->setDistance((float) ($activityData['distance'] ?? 0))
                ->setElevation((float) ($activityData['total_elevation_gain'] ?? 0))
                ->setMovingTime((int) ($activityData['moving_time'] ?? 0))
                ->setAverageHeartRate(isset($activityData['average_heartrate']) ? (float) $activityData['average_heartrate'] : null)
                ->setMaxHeartRate(isset($activityData['max_heartrate']) ? (float) $activityData['max_heartrate'] : null)
                ->setExternalId($activityData['external_id'] ?? null)
                ->setRawData($activityData);

            $this->entityManager->persist($activity);
        }

        $this->entityManager->flush();

        $io->success(sprintf(
            'Import terminé : %d créée(s), %d mise(s) à jour.',
            $created,
            $updated
        ));

        return Command::SUCCESS;
    }
}
