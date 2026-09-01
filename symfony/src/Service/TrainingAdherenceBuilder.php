<?php

namespace App\Service;

use App\Entity\PlannedTrainingSession;
use App\Repository\ActivityRepository;
use App\Repository\HevyWorkoutRepository;
use App\Repository\PlannedTrainingSessionRepository;

final class TrainingAdherenceBuilder
{
    public function __construct(
        private readonly PlannedTrainingSessionRepository $plannedRepository,
        private readonly ActivityRepository $activityRepository,
        private readonly HevyWorkoutRepository $workoutRepository,
        private readonly PlannedSessionMatcher $matcher,
        private readonly TrainingLoadCalculator $loadCalculator,
    ) {}

    public function build(int $weeks = 8): array
    {
        $timezone = new \DateTimeZone('Europe/Paris');
        $now = new \DateTimeImmutable('now', $timezone);
        $end = $now->modify('sunday this week')->setTime(23, 59, 59);
        $start = $end->modify(sprintf('-%d weeks', $weeks - 1))->modify('monday this week')->setTime(0, 0);
        $planned = $this->plannedRepository->findBetween($start, $end);
        $activities = $this->activityRepository->findBetweenDates($start->modify('-1 day'), $end->modify('+1 day'));
        $workouts = $this->workoutRepository->findBetweenWithDetails($start->modify('-1 day'), $end->modify('+1 day'));
        $usedActual = [];
        $sessions = [];

        foreach ($planned as $session) {
            $availableActivities = array_values(array_filter($activities, fn ($item): bool => !isset($usedActual['Strava|'.$item->getStravaId()])));
            $availableWorkouts = array_values(array_filter($workouts, fn ($item): bool => !isset($usedActual['Hevy|'.$item->getHevyId()])));
            $match = $this->matcher->match($session, $availableActivities, $availableWorkouts, $now);
            if (($match['actual']['external_id'] ?? null) !== null) $usedActual[$match['actual']['source'].'|'.$match['actual']['external_id']] = true;
            $sessions[] = $this->sessionMetrics($session, $match);
        }

        $history = [];
        for ($index = 0; $index < $weeks; $index++) {
            $weekStart = $start->modify('+'.$index.' weeks');
            $weekEnd = $weekStart->modify('sunday this week')->setTime(23, 59, 59);
            $weekSessions = array_values(array_filter($sessions, static fn (array $item): bool => $item['timestamp'] >= $weekStart->getTimestamp() && $item['timestamp'] <= $weekEnd->getTimestamp()));
            $history[] = $this->aggregate($weekSessions, $weekStart, $weekEnd);
        }

        $current = $history[array_key_last($history)];
        return ['generated_at' => $now->format('Y-m-d H:i:s'), 'current_week' => $current, 'history' => $history, 'totals' => $this->aggregate($sessions, $start, $end)];
    }

    private function sessionMetrics(PlannedTrainingSession $session, array $match): array
    {
        $plannedLoad = $this->plannedLoad($session);
        $actual = $match['actual'];
        $actualLoad = 0.0;
        if ($actual) {
            $actualLoad = $actual['source'] === 'Strava'
                ? $this->loadCalculator->running((float) ($actual['distance'] ?? 0), (float) ($actual['elevation'] ?? 0), (int) ($actual['duration'] ?? 0) * 60)
                : $this->loadCalculator->strength((float) ($actual['volume'] ?? 0), (int) ($actual['working_sets'] ?? 0), (int) ($actual['duration'] ?? 0) * 60);
        }
        return [
            'timestamp' => $session->getScheduledDate()->getTimestamp(), 'cancelled' => $session->isCancelled(), 'status' => $match['status'],
            'planned_distance' => $session->getPlannedDistanceKm() ?? 0, 'actual_distance' => $actual['distance'] ?? 0,
            'planned_elevation' => $session->getPlannedElevationM() ?? 0, 'actual_elevation' => $actual['elevation'] ?? 0,
            'planned_duration' => $session->getPlannedDurationMinutes() ?? 0, 'actual_duration' => $actual['duration'] ?? 0,
            'planned_load' => $plannedLoad, 'actual_load' => $actualLoad,
        ];
    }

    private function plannedLoad(PlannedTrainingSession $session): float
    {
        $duration = ($session->getPlannedDurationMinutes() ?? 0) * 60;
        if (in_array($session->getSport(), ['trail', 'running'], true)) return $this->loadCalculator->running($session->getPlannedDistanceKm() ?? 0, $session->getPlannedElevationM() ?? 0, $duration);
        if ($session->getSport() !== 'strength') return round($duration / 60, 1);
        $sets = 0; $volume = 0.0;
        foreach ($session->getExercises() as $exercise) {
            $exerciseSets = (int) ($exercise['sets'] ?? 0); $sets += $exerciseSets;
            $reps = $this->averageReps($exercise['reps'] ?? 0); $volume += $exerciseSets * $reps * (float) ($exercise['weight_kg'] ?? 0);
        }
        return $this->loadCalculator->strength($volume, $sets, $duration);
    }

    private function aggregate(array $sessions, \DateTimeImmutable $start, \DateTimeImmutable $end): array
    {
        $active = array_values(array_filter($sessions, static fn (array $item): bool => !$item['cancelled']));
        $counts = ['completed' => 0, 'partial' => 0, 'missed' => 0, 'future' => 0];
        foreach ($active as $item) if (isset($counts[$item['status']])) $counts[$item['status']]++;
        $eligible = $counts['completed'] + $counts['partial'] + $counts['missed'];
        $adherence = $eligible > 0 ? (($counts['completed'] + .5 * $counts['partial']) / $eligible) * 100 : null;
        return [
            'label' => 'S'.$start->format('W'), 'range' => $start->format('d/m').' – '.$end->format('d/m'), 'planned_sessions' => count($active),
            'completed' => $counts['completed'], 'partial' => $counts['partial'], 'missed' => $counts['missed'], 'future' => $counts['future'],
            'adherence_percent' => $adherence !== null ? round($adherence) : null,
            'planned_distance' => round(array_sum(array_column($active, 'planned_distance')), 1), 'actual_distance' => round(array_sum(array_column($active, 'actual_distance')), 1),
            'planned_elevation' => round(array_sum(array_column($active, 'planned_elevation'))), 'actual_elevation' => round(array_sum(array_column($active, 'actual_elevation'))),
            'planned_duration' => round(array_sum(array_column($active, 'planned_duration'))), 'actual_duration' => round(array_sum(array_column($active, 'actual_duration'))),
            'planned_load' => round(array_sum(array_column($active, 'planned_load')), 1), 'actual_load' => round(array_sum(array_column($active, 'actual_load')), 1),
        ];
    }

    private function averageReps(mixed $reps): float
    {
        if (is_numeric($reps)) return (float) $reps;
        if (is_string($reps) && preg_match('/(\d+)\s*[-–]\s*(\d+)/', $reps, $matches)) return ((int) $matches[1] + (int) $matches[2]) / 2;
        return 0;
    }
}
