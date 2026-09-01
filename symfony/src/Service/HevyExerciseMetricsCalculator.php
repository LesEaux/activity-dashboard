<?php

namespace App\Service;

use App\Entity\HevyWorkoutExercise;
use App\Entity\HevyWorkoutSet;

final class HevyExerciseMetricsCalculator
{
    public function calculate(HevyWorkoutExercise $exercise): array
    {
        $volume = 0.0;
        $maxWeight = 0.0;
        $totalReps = 0;
        $bestSetReps = 0;
        $setCount = 0;

        foreach ($exercise->getHevyWorkoutSets() as $set) {
            if (!$set instanceof HevyWorkoutSet || $set->getType() === 'warmup') {
                continue;
            }

            $setCount++;
            $weight = $set->getWeightKg() ?? 0.0;
            $reps = $set->getReps() ?? 0;
            $volume += $weight * $reps;
            $maxWeight = max($maxWeight, $weight);
            $totalReps += $reps;
            $bestSetReps = max($bestSetReps, $reps);
        }

        $workout = $exercise->getWorkout();
        $duration = $workout?->getEndTime() && $workout->getStartTime()
            ? max(0, $workout->getEndTime()->getTimestamp() - $workout->getStartTime()->getTimestamp())
            : 0;

        return [
            'date' => $workout?->getStartTime()?->format('d/m') ?? '-',
            'date_iso' => $workout?->getStartTime()?->format('Y-m-d'),
            'timestamp' => $workout?->getStartTime()?->getTimestamp() ?? 0,
            'max_weight' => round($maxWeight, 1),
            'volume' => round($volume, 1),
            'total_reps' => $totalReps,
            'best_set_reps' => $bestSetReps,
            'sets' => $setCount,
            'duration_minutes' => (int) round($duration / 60),
        ];
    }
}
