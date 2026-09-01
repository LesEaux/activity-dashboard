<?php

namespace App\Service;

final class HevyProgressAnalysisService
{
    private const STAGNATION_APPEARANCES = 4;
    private const STAGNATION_TOLERANCE_PERCENT = 2.0;
    private const REGRESSION_THRESHOLD_PERCENT = 5.0;
    private const ABSENCE_DAYS = 14;

    public function analyze(array $appearances, ?\DateTimeImmutable $now = null): array
    {
        $now ??= new \DateTimeImmutable('now', new \DateTimeZone('Europe/Paris'));
        $recent = array_slice($appearances, -8);
        $metric = $this->selectPerformanceMetric($recent);
        $values = array_column($recent, $metric);
        $first = $values[0] ?? 0;
        $last = $values[array_key_last($values)] ?? 0;
        $progression = $first > 0 ? (($last - $first) / $first) * 100 : null;
        $lastAppearance = $appearances[array_key_last($appearances)] ?? null;
        $daysSinceLast = $lastAppearance
            ? max(0, (int) floor(($now->getTimestamp() - $lastAppearance['timestamp']) / 86400))
            : null;

        $lastProgression = $this->findLastProgression($appearances, $metric);
        $frequency = $this->calculateWeeklyFrequency($appearances, $now);
        $stagnationCount = $this->detectStagnation($values);
        $regression = $this->detectRegression($values);

        return [
            'metric' => $metric,
            'progression_percent' => $progression !== null ? round($progression, 1) : null,
            'stagnation_appearances' => $stagnationCount,
            'is_stagnating' => $stagnationCount >= self::STAGNATION_APPEARANCES,
            'is_regressing' => $regression,
            'last_progression_date' => $lastProgression['date_iso'] ?? null,
            'days_since_last' => $daysSinceLast,
            'is_absent' => $daysSinceLast !== null && $daysSinceLast >= self::ABSENCE_DAYS,
            'weekly_frequency' => $frequency,
            'status' => $this->resolveStatus($progression, $stagnationCount, $regression, $daysSinceLast),
        ];
    }

    private function selectPerformanceMetric(array $appearances): string
    {
        return max(array_column($appearances, 'max_weight') ?: [0]) > 0 ? 'max_weight' : 'total_reps';
    }

    private function detectStagnation(array $values): int
    {
        if (count($values) < self::STAGNATION_APPEARANCES) {
            return 0;
        }

        $best = 0.0;
        $withoutProgress = 0;
        foreach ($values as $value) {
            if ($value > $best * (1 + self::STAGNATION_TOLERANCE_PERCENT / 100)) {
                $best = (float) $value;
                $withoutProgress = 0;
            } else {
                $withoutProgress++;
            }
        }

        return $withoutProgress;
    }

    private function detectRegression(array $values): bool
    {
        if (count($values) < 4) {
            return false;
        }

        $lastFour = array_slice($values, -4);
        $previousAverage = ($lastFour[0] + $lastFour[1]) / 2;
        $recentAverage = ($lastFour[2] + $lastFour[3]) / 2;

        return $previousAverage > 0
            && $recentAverage < $previousAverage * (1 - self::REGRESSION_THRESHOLD_PERCENT / 100);
    }

    private function findLastProgression(array $appearances, string $metric): ?array
    {
        $record = 0.0;
        $lastProgression = null;
        foreach ($appearances as $appearance) {
            if ($appearance[$metric] > $record) {
                $record = $appearance[$metric];
                $lastProgression = $appearance;
            }
        }

        return $lastProgression;
    }

    private function calculateWeeklyFrequency(array $appearances, \DateTimeImmutable $now): float
    {
        $eightWeeksAgo = $now->modify('-56 days')->getTimestamp();
        $recentCount = count(array_filter($appearances, static fn (array $item): bool => $item['timestamp'] >= $eightWeeksAgo));

        return round($recentCount / 8, 1);
    }

    private function resolveStatus(?float $progression, int $stagnation, bool $regression, ?int $daysSinceLast): string
    {
        if ($daysSinceLast !== null && $daysSinceLast >= self::ABSENCE_DAYS) return 'absent';
        if ($regression) return 'regression';
        if ($stagnation >= self::STAGNATION_APPEARANCES) return 'stagnation';
        if ($progression !== null && $progression >= 5) return 'progression';

        return 'stable';
    }
}
