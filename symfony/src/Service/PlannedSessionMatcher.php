<?php

namespace App\Service;

use App\Entity\Activity;
use App\Entity\HevyWorkout;
use App\Entity\PlannedTrainingSession;

final class PlannedSessionMatcher
{
    public function match(PlannedTrainingSession $planned, array $activities, array $workouts, ?\DateTimeImmutable $now = null): array
    {
        $now ??= new \DateTimeImmutable('now', new \DateTimeZone('Europe/Paris'));
        if ($planned->isCancelled()) return ['status' => 'cancelled', 'score' => null, 'actual' => null, 'locked' => true];
        if ($planned->isMatchLocked()) return $this->lockedMatch($planned, $activities, $workouts);
        $candidates = $planned->getSport() === 'strength'
            ? array_map(fn (HevyWorkout $item): array => $this->scoreStrength($planned, $item), $workouts)
            : array_map(fn (Activity $item): array => $this->scoreActivity($planned, $item), $activities);
        $candidates = array_values(array_filter($candidates, static fn (array $item): bool => $item['score'] >= 35));
        usort($candidates, static fn (array $a, array $b): int => $b['score'] <=> $a['score']);
        $match = $candidates[0] ?? null;

        if ($match === null) $status = $planned->getScheduledDate() >= $now->setTime(0, 0) ? 'future' : 'missed';
        elseif ($match['score'] >= 75) $status = 'completed';
        else $status = 'partial';

        return ['status' => $status, 'score' => $match['score'] ?? null, 'actual' => $match['actual'] ?? null, 'locked' => false];
    }

    private function lockedMatch(PlannedTrainingSession $planned, array $activities, array $workouts): array
    {
        $actual = null;
        if ($planned->getMatchedSource() === 'strava') {
            foreach ($activities as $activity) if ($activity->getStravaId() === $planned->getMatchedExternalId()) { $actual = $this->scoreActivity($planned, $activity)['actual']; break; }
        }
        if ($planned->getMatchedSource() === 'hevy') {
            foreach ($workouts as $workout) if ($workout->getHevyId() === $planned->getMatchedExternalId()) { $actual = $this->scoreStrength($planned, $workout)['actual']; break; }
        }

        return ['status' => $planned->getManualStatus() ?? ($actual ? 'completed' : 'missed'), 'score' => $actual ? 100 : null, 'actual' => $actual, 'locked' => true];
    }

    private function scoreActivity(PlannedTrainingSession $planned, Activity $activity): array
    {
        $allowedTypes = in_array($planned->getSport(), ['trail', 'running'], true) ? ['Run', 'TrailRun'] : [];
        if (!in_array($activity->getSportType(), $allowedTypes, true)) return ['score' => 0, 'actual' => null];
        $dayDiff = abs((int) $planned->getScheduledDate()->diff($activity->getStartDate()->setTime(0, 0))->format('%r%a'));
        if ($dayDiff > 1) return ['score' => 0, 'actual' => null];
        $score = $dayDiff === 0 ? 50 : 30;
        $actualDistance = ($activity->getDistance() ?? 0) / 1000;
        $actualDuration = ($activity->getMovingTime() ?? 0) / 60;
        $score += $this->similarity($planned->getPlannedDistanceKm(), $actualDistance, 20);
        $score += $this->similarity($planned->getPlannedDurationMinutes(), $actualDuration, 20);
        $score += $this->similarity($planned->getPlannedElevationM(), $activity->getElevation() ?? 0, 10);

        return ['score' => (int) min(100, round($score)), 'actual' => [
            'source' => 'Strava', 'external_id' => $activity->getStravaId(), 'title' => $activity->getName(), 'date' => $activity->getStartDate()->format('d/m/Y H:i'),
            'duration' => round($actualDuration), 'distance' => round($actualDistance, 1), 'elevation' => round($activity->getElevation() ?? 0),
        ]];
    }

    private function scoreStrength(PlannedTrainingSession $planned, HevyWorkout $workout): array
    {
        $dayDiff = abs((int) $planned->getScheduledDate()->diff($workout->getStartTime()->setTime(0, 0))->format('%r%a'));
        if ($dayDiff > 1) return ['score' => 0, 'actual' => null];
        $score = $dayDiff === 0 ? 55 : 30;
        $duration = $workout->getEndTime() ? ($workout->getEndTime()->getTimestamp() - $workout->getStartTime()->getTimestamp()) / 60 : 0;
        $score += $this->similarity($planned->getPlannedDurationMinutes(), $duration, 25);
        $plannedNames = array_map(static fn (array $exercise): string => mb_strtolower((string) ($exercise['name'] ?? '')), $planned->getExercises());
        $actualNames = array_map(static fn ($exercise): string => mb_strtolower((string) $exercise->getTitle()), $workout->getExercises()->toArray());
        $workingSets = 0; $volume = 0.0;
        foreach ($workout->getExercises() as $exercise) foreach ($exercise->getHevyWorkoutSets() as $set) {
            if ($set->getType() === 'warmup') continue;
            $workingSets++; $volume += ($set->getWeightKg() ?? 0) * ($set->getReps() ?? 0);
        }
        $overlap = count(array_intersect($plannedNames, $actualNames));
        if ($plannedNames !== []) $score += min(20, ($overlap / count($plannedNames)) * 20); else $score += 10;

        return ['score' => (int) min(100, round($score)), 'actual' => [
            'source' => 'Hevy', 'external_id' => $workout->getHevyId(), 'title' => $workout->getTitle(), 'date' => $workout->getStartTime()->format('d/m/Y H:i'),
            'duration' => round($duration), 'exercise_count' => count($actualNames), 'working_sets' => $workingSets, 'volume' => round($volume), 'exercises' => $actualNames,
        ]];
    }

    private function similarity(int|float|null $planned, int|float $actual, int $points): float
    {
        if ($planned === null || $planned <= 0) return $points / 2;
        return max(0, 1 - abs($actual - $planned) / $planned) * $points;
    }
}
