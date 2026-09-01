<?php

namespace App\Service;

use App\Repository\ActivityRepository;

class TrainingSummaryBuilder
{
    private \DateTimeZone $timezone;

    public function __construct(
        private readonly ActivityRepository $activityRepository,
        private readonly CrossTrainingAnalysisBuilder $crossTrainingAnalysisBuilder,
        private readonly DailyCoachBuilder $dailyCoachBuilder,
    ) {
        $this->timezone = new \DateTimeZone('Europe/Paris');
    }

    public function build(): array
    {
        $now = new \DateTimeImmutable('now', $this->timezone);

        $rolling7 = $this->buildSummary($now->modify('-7 days'), $now, true);
        $previous7 = $this->buildSummary($now->modify('-14 days'), $now->modify('-7 days'), false);
        $calendarWeek = $this->buildSummary(
            new \DateTimeImmutable('monday this week 00:00:00', $this->timezone),
            new \DateTimeImmutable('sunday this week 23:59:59', $this->timezone),
            true
        );
        $last4Weeks = $this->buildSummary($now->modify('-28 days'), $now, false);

        $trainingLoad = $this->crossTrainingAnalysisBuilder->build();
        $summary = [
            'generated_at' => $now->format('Y-m-d H:i:s'),
            'main_period' => 'rolling_7_days',
            'rolling_7_days' => $rolling7,
            'previous_7_days' => $previous7,
            'calendar_week' => $calendarWeek,
            'last_4_weeks' => [
                'from' => $now->modify('-28 days')->format('Y-m-d'),
                'to' => $now->format('Y-m-d'),
                'running_average_km_per_week' => $last4Weeks['running']['distance_km'] / 4,
                'running_average_elevation_m_per_week' => $last4Weeks['running']['elevation_m'] / 4,
                'average_training_time_h_per_week' => $last4Weeks['total']['time_h'] / 4,
                'total_running_km' => $last4Weeks['running']['distance_km'],
                'total_elevation_m' => $last4Weeks['running']['elevation_m'],
                'total_strength_sessions' => $last4Weeks['strength']['sessions'],
                'longest_run_km' => $last4Weeks['running']['longest_run_km'],
            ],
            'weekly_history' => $this->buildWeeklyHistory(8),
            'changes_vs_previous_7_days' => $this->buildChanges($rolling7, $previous7),
            'goal' => $this->buildGoal($rolling7, $last4Weeks),
            'insights' => $this->buildInsights($rolling7, $previous7),
            'training_load' => $trainingLoad,
            'daily_coach' => $this->dailyCoachBuilder->build($trainingLoad),
        ];

        $this->roundFloats($summary);

        return $summary;
    }

    private function buildSummary(\DateTimeImmutable $start, \DateTimeImmutable $end, bool $withActivities): array
    {
        $activities = $this->activityRepository->findBetweenDates($start, $end);

        $summary = [
            'from' => $start->format('Y-m-d H:i'),
            'to' => $end->format('Y-m-d H:i'),
            'activities' => [],
            'running' => [
                'sessions' => 0,
                'distance_km' => 0,
                'elevation_m' => 0,
                'time_h' => 0,
                'longest_run_km' => 0,
                'average_pace_min_km' => null,
            ],
            'walking' => [
                'sessions' => 0,
                'distance_km' => 0,
                'time_h' => 0,
            ],
            'strength' => [
                'sessions' => 0,
                'time_h' => 0,
            ],
            'total' => [
                'sessions' => 0,
                'time_h' => 0,
            ],
        ];

        foreach ($activities as $activity) {
            $sportType = $activity->getSportType();
            $durationHours = $activity->getMovingTime() / 3600;
            $distanceKm = $activity->getDistance() / 1000;

            $summary['total']['sessions']++;
            $summary['total']['time_h'] += $durationHours;

            if ($withActivities) {
                $summary['activities'][] = [
                    'date' => $activity->getStartDate()->format('Y-m-d H:i'),
                    'name' => $activity->getName(),
                    'sport_type' => $sportType,
                    'device' => $activity->getDeviceName(),
                    'distance_km' => round($distanceKm, 2),
                    'elevation_m' => $activity->getElevation(),
                    'duration_min' => round($activity->getMovingTime() / 60),
                    'average_hr' => $activity->getAverageHeartRate(),
                    'max_hr' => $activity->getMaxHeartRate(),
                ];
            }

            if (in_array($sportType, ['Run', 'TrailRun'], true)) {
                $summary['running']['sessions']++;
                $summary['running']['distance_km'] += $distanceKm;
                $summary['running']['elevation_m'] += $activity->getElevation();
                $summary['running']['time_h'] += $durationHours;
                $summary['running']['longest_run_km'] = max($summary['running']['longest_run_km'], $distanceKm);
            }

            if ($sportType === 'Walk') {
                $summary['walking']['sessions']++;
                $summary['walking']['distance_km'] += $distanceKm;
                $summary['walking']['time_h'] += $durationHours;
            }

            if ($sportType === 'WeightTraining') {
                $summary['strength']['sessions']++;
                $summary['strength']['time_h'] += $durationHours;
            }
        }

        if ($summary['running']['distance_km'] > 0 && $summary['running']['time_h'] > 0) {
            $summary['running']['average_pace_min_km'] =
                ($summary['running']['time_h'] * 60) / $summary['running']['distance_km'];
        }

        return $summary;
    }

    private function buildChanges(array $current, array $previous): array
    {
        return [
            'running_distance_percent' => $this->percentChange($current['running']['distance_km'], $previous['running']['distance_km']),
            'running_elevation_percent' => $this->percentChange($current['running']['elevation_m'], $previous['running']['elevation_m']),
            'training_time_percent' => $this->percentChange($current['total']['time_h'], $previous['total']['time_h']),
            'strength_sessions_diff' => $current['strength']['sessions'] - $previous['strength']['sessions'],
        ];
    }

    private function buildGoal(array $rolling7, array $last4Weeks): array
    {
        $goalDate = new \DateTimeImmutable('2026-10-10', $this->timezone);
        $today = new \DateTimeImmutable('now', $this->timezone);

        return [
            'name' => 'Ultra Auvergne',
            'date' => $goalDate->format('Y-m-d'),
            'days_remaining' => max(0, $today->diff($goalDate)->days),
            'target_weekly_km' => ['min' => 50, 'max' => 60],
            'target_weekly_elevation_m' => ['min' => 1200, 'max' => 2000],
            'rolling_7_days_km_completion_percent' => ($rolling7['running']['distance_km'] / 50) * 100,
            'rolling_7_days_elevation_completion_percent' => ($rolling7['running']['elevation_m'] / 1200) * 100,
            'last_4_weeks_average_km_completion_percent' => (($last4Weeks['running']['distance_km'] / 4) / 50) * 100,
        ];
    }

    private function buildInsights(array $current, array $previous): array
    {
        $insights = [];

        $runningKm = $current['running']['distance_km'];
        $longestRun = $current['running']['longest_run_km'];
        $strengthSessions = $current['strength']['sessions'];
        $changeKm = $this->percentChange($current['running']['distance_km'], $previous['running']['distance_km']);

        $insights[] = $runningKm < 15
            ? 'Volume course faible sur les 7 derniers jours.'
            : 'Volume course correct sur les 7 derniers jours.';

        $insights[] = $longestRun < 10
            ? 'Aucune vraie sortie longue sur les 7 derniers jours.'
            : 'Sortie longue présente sur les 7 derniers jours.';

        $insights[] = $strengthSessions >= 2
            ? 'Bonne régularité en musculation.'
            : 'Musculation légère sur les 7 derniers jours.';

        if ($changeKm !== null && $changeKm > 25) {
            $insights[] = 'Hausse importante du volume course par rapport aux 7 jours précédents : attention à la fatigue.';
        }

        if ($changeKm !== null && $changeKm < -25) {
            $insights[] = 'Baisse importante du volume course par rapport aux 7 jours précédents.';
        }

        return $insights;
    }

    private function percentChange(float|int $current, float|int $previous): ?float
    {
        if ($previous == 0) {
            return $current > 0 ? 100.0 : null;
        }

        return (($current - $previous) / $previous) * 100;
    }

    private function roundFloats(array &$data): void
    {
        array_walk_recursive($data, function (&$value) {
            if (is_float($value)) {
                $value = round($value, 2);
            }
        });
    }

    private function buildWeeklyHistory(int $weeks = 8): array
    {
        $history = [];
        $now = new \DateTimeImmutable('now', $this->timezone);

        for ($i = $weeks - 1; $i >= 0; $i--) {
            $weekStart = $now
                ->modify('-'.$i.' weeks')
                ->modify('monday this week 00:00:00');

            $weekEnd = $weekStart->modify('sunday this week 23:59:59');

            $summary = $this->buildSummary($weekStart, $weekEnd, false);

            $history[] = [
                'week' => $weekStart->format('W'),
                'label' => 'S'.$weekStart->format('W'),
                'date_range' => sprintf(
                    '%s %s → %s %s',
                    $weekStart->format('d'),
                    $this->getFrenchMonth($weekStart),
                    $weekEnd->format('d'),
                    $this->getFrenchMonth($weekEnd)
                ),
                'from' => $weekStart->format('Y-m-d'),
                'to' => $weekEnd->format('Y-m-d'),
                'running_km' => $summary['running']['distance_km'],
                'elevation_m' => $summary['running']['elevation_m'],
                'training_time_h' => $summary['total']['time_h'],
                'strength_sessions' => $summary['strength']['sessions'],
                'longest_run_km' => $summary['running']['longest_run_km'],
            ];
        }

        return $history;
    }

    private function getFrenchMonth(\DateTimeImmutable $date): string
    {
        return [
            '01' => 'janv.',
            '02' => 'févr.',
            '03' => 'mars',
            '04' => 'avr.',
            '05' => 'mai',
            '06' => 'juin',
            '07' => 'juil.',
            '08' => 'août',
            '09' => 'sept.',
            '10' => 'oct.',
            '11' => 'nov.',
            '12' => 'déc.',
        ][$date->format('m')];
    }
}
