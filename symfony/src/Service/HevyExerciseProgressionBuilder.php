<?php

namespace App\Service;

use App\Repository\HevyExerciseTemplateRepository;
use App\Repository\HevyWorkoutExerciseRepository;

final class HevyExerciseProgressionBuilder
{
    public function __construct(
        private readonly HevyWorkoutExerciseRepository $exerciseRepository,
        private readonly HevyExerciseTemplateRepository $templateRepository,
        private readonly MuscleGroupCatalog $muscleGroups,
        private readonly HevyExerciseMetricsCalculator $metricsCalculator,
        private readonly HevyProgressAnalysisService $analysisService,
    ) {
    }

    public function build(?string $selectedTemplateId): array
    {
        $options = $this->buildOptions();
        $selectedTemplateId = $selectedTemplateId ?: ($options[0]['id'] ?? null);

        return [
            'groups' => $this->groupOptions($options),
            'selected_id' => $selectedTemplateId,
            'details' => $selectedTemplateId ? $this->buildDetails($selectedTemplateId) : null,
            'insights' => $this->buildInsights(),
        ];
    }

    private function buildOptions(): array
    {
        $usage = $this->exerciseRepository->findUsageSummary();
        $templates = [];

        foreach ($this->templateRepository->findBy(['hevyId' => array_column($usage, 'template_id')]) as $template) {
            $templates[$template->getHevyId()] = $template;
        }

        return array_map(function (array $row) use ($templates): array {
            $template = $templates[$row['template_id']] ?? null;
            $group = $template?->getPrimaryMuscleGroup() ?? 'other';

            return [
                'id' => $row['template_id'],
                'title' => $row['title'],
                'frequency' => (int) $row['frequency'],
                'group' => $group,
                'group_label' => $this->muscleGroups->label($group),
                'group_order' => $this->muscleGroups->order($group),
            ];
        }, $usage);
    }

    private function groupOptions(array $options): array
    {
        $groups = [];
        foreach ($options as $option) {
            $key = $option['group'];
            $groups[$key] ??= ['label' => $option['group_label'], 'order' => $option['group_order'], 'exercises' => []];
            $groups[$key]['exercises'][] = $option;
        }
        uasort($groups, static fn (array $a, array $b): int => $a['order'] <=> $b['order']);

        return array_values($groups);
    }

    private function buildDetails(string $templateId): ?array
    {
        $history = $this->exerciseRepository->findHistoryForTemplate($templateId);
        if ($history === []) {
            return null;
        }

        $appearances = array_map($this->metricsCalculator->calculate(...), $history);
        $recent = array_slice($appearances, -8);
        $maxWeight = max(array_column($appearances, 'max_weight'));
        $bestVolume = max(array_column($appearances, 'volume'));
        $bestReps = max(array_column($appearances, 'best_set_reps'));
        $first = $recent[0]['max_weight'];
        $last = $recent[array_key_last($recent)]['max_weight'];
        $progression = $first > 0 ? (($last - $first) / $first) * 100 : null;
        $template = $this->templateRepository->find($templateId);
        $analysis = $this->analysisService->analyze($appearances);

        return [
            'title' => $history[array_key_last($history)]->getTitle(),
            'primary_muscle' => $this->muscleGroups->label($template?->getPrimaryMuscleGroup()),
            'secondary_muscles' => array_map($this->muscleGroups->label(...), $template?->getSecondaryMuscleGroups() ?? []),
            'equipment' => $template?->getEquipment(),
            'frequency' => count($appearances),
            'records' => [
                'max_weight' => round($maxWeight, 1),
                'best_volume' => round($bestVolume, 1),
                'best_reps' => $bestReps,
                'progression_percent' => $progression !== null ? round($progression, 1) : null,
            ],
            'analysis' => $analysis,
            'chart' => [
                'labels' => array_column($recent, 'date'),
                'max_weight' => array_column($recent, 'max_weight'),
                'volume' => array_column($recent, 'volume'),
                'reps' => array_column($recent, 'total_reps'),
                'sets' => array_column($recent, 'sets'),
                'duration' => array_column($recent, 'duration_minutes'),
            ],
        ];
    }

    private function buildInsights(): array
    {
        $histories = [];
        foreach ($this->exerciseRepository->findAllHistoryWithDetails() as $exercise) {
            $templateId = $exercise->getExerciseTemplateId();
            if ($templateId === null) {
                continue;
            }
            $histories[$templateId]['title'] = $exercise->getTitle();
            $histories[$templateId]['appearances'][] = $this->metricsCalculator->calculate($exercise);
        }

        $insights = [];
        foreach ($histories as $history) {
            if (count($history['appearances']) < 3) {
                continue;
            }

            $analysis = $this->analysisService->analyze($history['appearances']);
            $insight = $this->formatInsight($history['title'], $analysis);
            if ($insight !== null) {
                $insights[] = $insight;
            }
        }

        usort($insights, static fn (array $a, array $b): int => $a['priority'] <=> $b['priority']);

        $balancedInsights = [];
        $statusCounts = [];
        foreach ($insights as $insight) {
            $statusCounts[$insight['status']] ??= 0;
            if ($statusCounts[$insight['status']] >= 2) {
                continue;
            }
            $statusCounts[$insight['status']]++;
            $balancedInsights[] = $insight;
        }

        return array_slice($balancedInsights, 0, 6);
    }

    private function formatInsight(string $title, array $analysis): ?array
    {
        return match ($analysis['status']) {
            'regression' => [
                'status' => 'regression', 'type' => 'danger', 'icon' => 'bi-graph-down-arrow', 'priority' => 10,
                'title' => sprintf('%s régresse', $title),
                'message' => 'La moyenne des deux dernières séances est en baisse de plus de 5 %.',
            ],
            'absent' => [
                'status' => 'absent', 'type' => 'warning', 'icon' => 'bi-calendar-x', 'priority' => 20,
                'title' => sprintf('%s : %d jours sans entraînement', $title, $analysis['days_since_last']),
                'message' => sprintf('Fréquence récente : %.1f séance par semaine.', $analysis['weekly_frequency']),
            ],
            'stagnation' => [
                'status' => 'stagnation', 'type' => 'warning', 'icon' => 'bi-pause-circle', 'priority' => 30,
                'title' => sprintf('%s stagne', $title),
                'message' => sprintf('Aucun nouveau meilleur résultat depuis %d apparitions.', $analysis['stagnation_appearances']),
            ],
            'progression' => [
                'status' => 'progression', 'type' => 'success', 'icon' => 'bi-arrow-up-right-circle', 'priority' => 40,
                'title' => sprintf('%s progresse', $title),
                'message' => sprintf('%+.1f %% sur les huit dernières apparitions.', $analysis['progression_percent']),
            ],
            default => null,
        };
    }
}
