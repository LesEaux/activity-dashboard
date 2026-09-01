<?php

namespace App\Service;

use App\Entity\PlannedTrainingSession;
use App\Repository\ActivityRepository;
use App\Repository\HevyWorkoutRepository;

final class TrainingSessionMatchCandidateBuilder
{
    public function __construct(private readonly ActivityRepository $activityRepository, private readonly HevyWorkoutRepository $workoutRepository) {}

    public function build(PlannedTrainingSession $session): array
    {
        $start = $session->getScheduledDate()->modify('-2 days')->setTime(0, 0);
        $end = $session->getScheduledDate()->modify('+2 days')->setTime(23, 59, 59);
        $candidates = [];
        foreach ($this->activityRepository->findBetweenDates($start, $end) as $activity) {
            if (!in_array($activity->getSportType(), ['Run', 'TrailRun'], true)) continue;
            $candidates[] = ['value' => 'strava|'.$activity->getStravaId(), 'label' => sprintf('Strava · %s · %s · %.1f km', $activity->getStartDate()->format('d/m H:i'), $activity->getName(), ($activity->getDistance() ?? 0) / 1000)];
        }
        foreach ($this->workoutRepository->findBetweenWithDetails($start, $end) as $workout) {
            $candidates[] = ['value' => 'hevy|'.$workout->getHevyId(), 'label' => sprintf('Hevy · %s · %s', $workout->getStartTime()->format('d/m H:i'), $workout->getTitle())];
        }
        return $candidates;
    }
}
