<?php

namespace App\Service;

final class TodayPageBuilder
{
    public function __construct(
        private readonly CrossTrainingAnalysisBuilder $crossTrainingBuilder,
        private readonly TrainingAdherenceBuilder $adherenceBuilder,
        private readonly DailyCoachBuilder $dailyCoachBuilder,
    ) {}

    public function build(): array
    {
        $training = $this->crossTrainingBuilder->build();
        $adherence = $this->adherenceBuilder->build();

        return [
            'date' => new \DateTimeImmutable('today', new \DateTimeZone('Europe/Paris')),
            'coach' => $this->dailyCoachBuilder->build($training, $adherence),
            'load' => $training['load'],
            'adherence' => $adherence['current_week'],
        ];
    }
}
