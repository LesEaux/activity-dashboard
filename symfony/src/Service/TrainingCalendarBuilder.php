<?php

namespace App\Service;

use App\Entity\PlannedTrainingSession;
use App\Repository\PlannedTrainingSessionRepository;
use App\Repository\ActivityRepository;
use App\Repository\HevyWorkoutRepository;

final class TrainingCalendarBuilder
{
    private array $matches = [];

    public function __construct(
        private readonly PlannedTrainingSessionRepository $repository,
        private readonly ActivityRepository $activityRepository,
        private readonly HevyWorkoutRepository $workoutRepository,
        private readonly PlannedSessionMatcher $matcher,
        private readonly TrainingAdherenceBuilder $adherenceBuilder,
        private readonly DailyCoachBuilder $dailyCoachBuilder,
    ) {}

    public function build(?string $month): array
    {
        $timezone = new \DateTimeZone('Europe/Paris');
        $current = $this->parseMonth($month, $timezone);
        $start = $current->modify('first day of this month')->setTime(0, 0);
        $end = $current->modify('last day of this month')->setTime(23, 59, 59);
        $sessions = $this->repository->findBetween($start, $end);
        $activities = $this->activityRepository->findBetweenDates($start->modify('-1 day'), $end->modify('+1 day'));
        $workouts = $this->workoutRepository->findBetweenWithDetails($start->modify('-1 day'), $end->modify('+1 day'));
        $this->matches = [];
        foreach ($sessions as $session) $this->matches[$session->getId()] = $this->matcher->match($session, $activities, $workouts);

        $adherence = $this->adherenceBuilder->build();

        return [
            'month' => $current->format('Y-m'), 'month_label' => $this->monthLabel($current),
            'previous_month' => $current->modify('-1 month')->format('Y-m'), 'next_month' => $current->modify('+1 month')->format('Y-m'),
            'session_count' => count($sessions),
            'events' => array_map($this->buildEvent(...), $sessions),
            'adherence' => $adherence['current_week'],
            'daily_coach' => $this->dailyCoachBuilder->build(null, $adherence),
        ];
    }

    private function parseMonth(?string $month, \DateTimeZone $timezone): \DateTimeImmutable
    {
        if ($month && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) return new \DateTimeImmutable($month.'-01', $timezone);
        return new \DateTimeImmutable('first day of this month', $timezone);
    }

    private function buildEvent(PlannedTrainingSession $session): array
    {
        $match = $this->matches[$session->getId()] ?? ['status' => 'future', 'score' => null, 'actual' => null];
        return [
            'id' => (string) $session->getId(), 'title' => $session->getTitle(),
            'start' => $session->getScheduledDate()->format('Y-m-d').($session->getStartTime() ? 'T'.$session->getStartTime()->format('H:i:s') : ''),
            'allDay' => $session->getStartTime() === null, 'className' => ['calendar-event-'.$session->getSport(), 'calendar-status-'.$match['status']],
            'extendedProps' => [
                'sport' => $session->getSport(), 'sessionType' => $session->getSessionType(), 'description' => $session->getDescription(),
                'duration' => $session->getPlannedDurationMinutes(), 'distance' => $session->getPlannedDistanceKm(), 'elevation' => $session->getPlannedElevationM(),
                'rpe' => $session->getRpe(), 'heartRateZone' => $session->getHeartRateZone(), 'exercises' => $session->getExercises(),
                'recovery' => $session->getRecovery(), 'coachNotes' => $session->getCoachNotes(),
                'matchStatus' => $match['status'], 'matchScore' => $match['score'], 'actual' => $match['actual'],
            ],
        ];
    }

    private function monthLabel(\DateTimeImmutable $date): string
    {
        $months = [1 => 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
        return $months[(int) $date->format('n')].' '.$date->format('Y');
    }
}
