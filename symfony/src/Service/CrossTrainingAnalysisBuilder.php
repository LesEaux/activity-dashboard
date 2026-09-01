<?php

namespace App\Service;

use App\Entity\Activity;
use App\Entity\HevyWorkout;
use App\Entity\HevyWorkoutSet;
use App\Repository\ActivityRepository;
use App\Repository\HevyExerciseTemplateRepository;
use App\Repository\HevyWorkoutRepository;

final class CrossTrainingAnalysisBuilder
{
    private const LEG_GROUPS = ['quadriceps', 'hamstrings', 'glutes', 'calves', 'adductors', 'abductors'];

    public function __construct(
        private readonly ActivityRepository $activityRepository,
        private readonly HevyWorkoutRepository $workoutRepository,
        private readonly HevyExerciseTemplateRepository $templateRepository,
        private readonly TrainingLoadCalculator $loadCalculator,
    ) {
    }

    public function build(): array
    {
        $now = new \DateTimeImmutable('now', new \DateTimeZone('Europe/Paris'));
        $start28 = $now->modify('-28 days');
        $start7 = $now->modify('-7 days');
        $runs = $this->buildRuns($this->activityRepository->findBetweenDates($start28, $now));
        $strength = $this->buildStrength($this->workoutRepository->findBetweenWithDetails($start28, $now));
        $allSessions = array_merge($runs, $strength);
        $acute = array_sum(array_column(array_filter($allSessions, static fn (array $session): bool => $session['timestamp'] >= $start7->getTimestamp()), 'load'));
        $total28 = array_sum(array_column($allSessions, 'load'));
        $ratio = $this->loadCalculator->ratio($acute, $total28);
        $zone = $this->loadCalculator->zone($ratio);
        $conflicts = $this->detectConflicts($strength, $runs);

        return [
            'generated_at' => $now->format('Y-m-d H:i:s'),
            'load' => [
                'acute_7_days' => round($acute, 1),
                'chronic_28_days_weekly' => round($total28 / 4, 1),
                'ratio' => $ratio,
                'zone' => $zone,
                'running_7_days' => round($this->sumRecentLoad($runs, $start7), 1),
                'strength_7_days' => round($this->sumRecentLoad($strength, $start7), 1),
            ],
            'conflicts' => $conflicts,
            'recommendations' => $this->buildRecommendations($zone, $conflicts, $runs, $strength, $start7),
            'recent_sessions' => array_slice($this->sortNewest($allSessions), 0, 12),
            'methodology' => [
                'running' => 'durée (min) + 2 × distance (km) + 3 × D+/100 m',
                'strength' => 'durée/2 (min) + 3 × séries de travail + volume/1 000 kg',
            ],
        ];
    }

    /** @param Activity[] $activities */
    private function buildRuns(array $activities): array
    {
        $runs = [];
        foreach ($activities as $activity) {
            if (!in_array($activity->getSportType(), ['Run', 'TrailRun'], true)) continue;
            $distance = ($activity->getDistance() ?? 0) / 1000;
            $elevation = $activity->getElevation() ?? 0;
            $duration = $activity->getMovingTime() ?? 0;
            $runs[] = [
                'type' => 'running', 'name' => $activity->getName(), 'date' => $activity->getStartDate()->format('d/m/Y H:i'),
                'timestamp' => $activity->getStartDate()->getTimestamp(), 'distance_km' => round($distance, 1), 'elevation_m' => round($elevation),
                'duration_minutes' => (int) round($duration / 60), 'load' => $this->loadCalculator->running($distance, $elevation, $duration),
                'is_long' => $distance >= 15 || $elevation >= 600 || $duration >= 7200,
            ];
        }
        return $runs;
    }

    /** @param HevyWorkout[] $workouts */
    private function buildStrength(array $workouts): array
    {
        $templateIds = [];
        foreach ($workouts as $workout) foreach ($workout->getExercises() as $exercise) if ($exercise->getExerciseTemplateId()) $templateIds[] = $exercise->getExerciseTemplateId();
        $groups = [];
        foreach ($this->templateRepository->findBy(['hevyId' => array_values(array_unique($templateIds))]) as $template) $groups[$template->getHevyId()] = $template->getPrimaryMuscleGroup();

        $sessions = [];
        foreach ($workouts as $workout) {
            $volume = 0.0; $sets = 0; $legVolume = 0.0; $legSets = 0;
            foreach ($workout->getExercises() as $exercise) {
                $isLeg = in_array($groups[$exercise->getExerciseTemplateId()] ?? null, self::LEG_GROUPS, true);
                foreach ($exercise->getHevyWorkoutSets() as $set) {
                    if (!$set instanceof HevyWorkoutSet || $set->getType() === 'warmup') continue;
                    $setVolume = ($set->getWeightKg() ?? 0) * ($set->getReps() ?? 0);
                    $sets++; $volume += $setVolume;
                    if ($isLeg) { $legSets++; $legVolume += $setVolume; }
                }
            }
            $duration = $workout->getEndTime() && $workout->getStartTime() ? max(0, $workout->getEndTime()->getTimestamp() - $workout->getStartTime()->getTimestamp()) : 0;
            $sessions[] = [
                'type' => 'strength', 'name' => $workout->getTitle(), 'date' => $workout->getStartTime()->format('d/m/Y H:i'),
                'timestamp' => $workout->getStartTime()->getTimestamp(), 'volume_kg' => round($volume), 'working_sets' => $sets,
                'leg_volume_kg' => round($legVolume), 'leg_sets' => $legSets, 'duration_minutes' => (int) round($duration / 60),
                'load' => $this->loadCalculator->strength($volume, $sets, $duration), 'is_heavy_legs' => $legSets >= 8 || $legVolume >= 3000,
            ];
        }
        return $sessions;
    }

    private function detectConflicts(array $strength, array $runs): array
    {
        $conflicts = [];
        foreach ($strength as $workout) {
            if (!$workout['is_heavy_legs']) continue;
            foreach ($runs as $run) {
                if (!$run['is_long']) continue;
                $hours = abs($run['timestamp'] - $workout['timestamp']) / 3600;
                if ($hours > 36) continue;
                $direction = $workout['timestamp'] < $run['timestamp'] ? 'avant' : 'après';
                $conflicts[] = [
                    'severity' => $hours <= 24 ? 'danger' : 'warning', 'hours' => round($hours),
                    'title' => sprintf('Jambes lourdes %s une sortie exigeante', $direction),
                    'message' => sprintf('%s et %s sont espacées de seulement %d h.', $workout['name'], $run['name'], round($hours)),
                ];
            }
        }
        usort($conflicts, static fn (array $a, array $b): int => $a['hours'] <=> $b['hours']);
        return $conflicts;
    }

    private function buildRecommendations(array $zone, array $conflicts, array $runs, array $strength, \DateTimeImmutable $start7): array
    {
        $recommendations = [];
        if ($zone['key'] === 'high') $recommendations[] = ['type' => 'danger', 'text' => 'Réduis l’intensité aujourd’hui et privilégie la récupération.'];
        elseif ($zone['key'] === 'elevated') $recommendations[] = ['type' => 'warning', 'text' => 'Évite d’ajouter une séance très exigeante sans récupération intermédiaire.'];
        elseif ($zone['key'] === 'balanced') $recommendations[] = ['type' => 'success', 'text' => 'Ta charge récente est cohérente avec ta base des quatre dernières semaines.'];
        elseif ($zone['key'] === 'low') $recommendations[] = ['type' => 'info', 'text' => 'Ta charge est sous ta moyenne récente : reprise progressive possible si tu te sens récupéré.'];
        if ($conflicts !== []) $recommendations[] = ['type' => 'warning', 'text' => 'Espace les grosses séances jambes et les sorties longues d’au moins 36 à 48 heures.'];
        $legSessions = count(array_filter($strength, static fn (array $item): bool => $item['timestamp'] >= $start7->getTimestamp() && $item['leg_sets'] > 0));
        $longRuns = count(array_filter($runs, static fn (array $item): bool => $item['timestamp'] >= $start7->getTimestamp() && $item['is_long']));
        if ($legSessions === 0) $recommendations[] = ['type' => 'info', 'text' => 'Aucun travail des jambes détecté sur les sept derniers jours.'];
        if ($longRuns === 0) $recommendations[] = ['type' => 'info', 'text' => 'Aucune sortie longue détectée sur les sept derniers jours.'];
        return array_slice($recommendations, 0, 4);
    }

    private function sumRecentLoad(array $sessions, \DateTimeImmutable $start): float { return array_sum(array_column(array_filter($sessions, static fn (array $item): bool => $item['timestamp'] >= $start->getTimestamp()), 'load')); }
    private function sortNewest(array $sessions): array { usort($sessions, static fn (array $a, array $b): int => $b['timestamp'] <=> $a['timestamp']); return $sessions; }
}
