<?php

namespace App\Service;

use App\Entity\HevyWorkout;
use App\Entity\HevyWorkoutSet;
use App\Repository\HevyWorkoutRepository;

final class HevyDashboardBuilder
{
    private \DateTimeZone $timezone;

    public function __construct(
        private readonly HevyWorkoutRepository $hevyWorkoutRepository,
    ) {
        $this->timezone = new \DateTimeZone('Europe/Paris');
    }

    public function build(): array
    {
        $now = new \DateTimeImmutable('now', $this->timezone);
        $start7Days = $now->modify('-7 days');

        $recentWorkouts = $this->hevyWorkoutRepository->findRecentWithDetails();
        $workouts7Days = $this->hevyWorkoutRepository->findBetweenWithDetails($start7Days, $now);

        return [
            'generated_at' => $now->format('Y-m-d H:i:s'),
            'stats' => $this->buildStats($workouts7Days),
            'recent_workouts' => array_map(
                fn (HevyWorkout $workout): array => $this->buildWorkoutData($workout),
                $recentWorkouts
            ),
        ];
    }

    /**
     * @param HevyWorkout[] $workouts
     */
    private function buildStats(array $workouts): array
    {
        $totalVolume = 0.0;
        $totalDurationSeconds = 0;
        $totalSets = 0;
        $totalExercises = 0;

        foreach ($workouts as $workout) {
            $totalVolume += $this->calculateWorkoutVolume($workout);
            $totalDurationSeconds += $this->calculateWorkoutDurationSeconds($workout);

            foreach ($workout->getExercises() as $exercise) {
                $totalExercises++;
                $totalSets += $exercise->getHevyWorkoutSets()->count();
            }
        }

        return [
            'workouts_7_days' => count($workouts),
            'volume_7_days_kg' => round($totalVolume, 1),
            'duration_7_days_minutes' => (int) round($totalDurationSeconds / 60),
            'duration_7_days_formatted' => $this->formatDuration($totalDurationSeconds),
            'sets_7_days' => $totalSets,
            'exercises_7_days' => $totalExercises,
        ];
    }

    private function buildWorkoutData(HevyWorkout $workout): array
    {
        $durationSeconds = $this->calculateWorkoutDurationSeconds($workout);

        $setCount = 0;
        $exerciseCount = 0;

        foreach ($workout->getExercises() as $exercise) {
            $exerciseCount++;
            $setCount += $exercise->getHevyWorkoutSets()->count();
        }

        return [
            'id' => $workout->getId(),
            'hevy_id' => $workout->getHevyId(),
            'title' => $workout->getTitle(),
            'description' => $workout->getDescription(),
            'date' => $workout->getStartTime()->format('d/m/Y'),
            'start_time' => $workout->getStartTime()->format('H:i'),
            'end_time' => $workout->getEndTime()?->format('H:i'),
            'duration_minutes' => (int) round($durationSeconds / 60),
            'duration_formatted' => $this->formatDuration($durationSeconds),
            'volume_kg' => round($this->calculateWorkoutVolume($workout), 1),
            'exercise_count' => $exerciseCount,
            'set_count' => $setCount,
        ];
    }

    private function calculateWorkoutVolume(HevyWorkout $workout): float
    {
        $volume = 0.0;

        foreach ($workout->getExercises() as $exercise) {
            foreach ($exercise->getHevyWorkoutSets() as $set) {
                if (!$set instanceof HevyWorkoutSet) {
                    continue;
                }

                /*
                 * On ignore les séries d'échauffement pour éviter de gonfler
                 * artificiellement le volume de travail.
                 */
                if ($set->getType() === 'warmup') {
                    continue;
                }

                $weight = $set->getWeightKg();
                $reps = $set->getReps();

                if ($weight === null || $reps === null) {
                    continue;
                }

                $volume += $weight * $reps;
            }
        }

        return $volume;
    }

    private function calculateWorkoutDurationSeconds(HevyWorkout $workout): int
    {
        $startTime = $workout->getStartTime();
        $endTime = $workout->getEndTime();

        if ($endTime === null || $endTime < $startTime) {
            return 0;
        }

        return $endTime->getTimestamp() - $startTime->getTimestamp();
    }

    private function formatDuration(int $seconds): string
    {
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);

        if ($hours === 0) {
            return sprintf('%d min', $minutes);
        }

        if ($minutes === 0) {
            return sprintf('%d h', $hours);
        }

        return sprintf('%d h %02d', $hours, $minutes);
    }
}
