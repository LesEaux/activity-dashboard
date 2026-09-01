<?php

namespace App\Service;

final class TrainingLoadCalculator
{
    public function running(float $distanceKm, float $elevationM, int $durationSeconds): float
    {
        return round(($durationSeconds / 60) + ($distanceKm * 2) + (($elevationM / 100) * 3), 1);
    }

    public function strength(float $volumeKg, int $workingSets, int $durationSeconds): float
    {
        return round(($durationSeconds / 120) + ($workingSets * 3) + ($volumeKg / 1000), 1);
    }

    public function ratio(float $acuteLoad, float $loadOver28Days): ?float
    {
        $chronicWeeklyLoad = $loadOver28Days / 4;

        return $chronicWeeklyLoad > 0 ? round($acuteLoad / $chronicWeeklyLoad, 2) : null;
    }

    public function zone(?float $ratio): array
    {
        if ($ratio === null) return ['key' => 'unknown', 'label' => 'Données insuffisantes', 'color' => 'secondary'];
        if ($ratio < .8) return ['key' => 'low', 'label' => 'Charge faible', 'color' => 'info'];
        if ($ratio <= 1.3) return ['key' => 'balanced', 'label' => 'Charge équilibrée', 'color' => 'success'];
        if ($ratio <= 1.5) return ['key' => 'elevated', 'label' => 'Charge élevée', 'color' => 'warning'];

        return ['key' => 'high', 'label' => 'Surcharge potentielle', 'color' => 'danger'];
    }
}
