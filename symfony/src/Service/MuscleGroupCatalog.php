<?php

namespace App\Service;

final class MuscleGroupCatalog
{
    private const GROUPS = [
        'chest' => ['label' => 'Pectoraux', 'order' => 10],
        'lats' => ['label' => 'Grand dorsal', 'order' => 20],
        'upper_back' => ['label' => 'Haut du dos', 'order' => 21],
        'traps' => ['label' => 'Trapèzes', 'order' => 22],
        'lower_back' => ['label' => 'Lombaires', 'order' => 23],
        'shoulders' => ['label' => 'Épaules', 'order' => 30],
        'biceps' => ['label' => 'Biceps', 'order' => 40],
        'triceps' => ['label' => 'Triceps', 'order' => 41],
        'forearms' => ['label' => 'Avant-bras', 'order' => 42],
        'quadriceps' => ['label' => 'Quadriceps', 'order' => 50],
        'hamstrings' => ['label' => 'Ischio-jambiers', 'order' => 51],
        'glutes' => ['label' => 'Fessiers', 'order' => 52],
        'adductors' => ['label' => 'Adducteurs', 'order' => 53],
        'abductors' => ['label' => 'Abducteurs', 'order' => 54],
        'calves' => ['label' => 'Mollets', 'order' => 55],
        'abdominals' => ['label' => 'Abdominaux', 'order' => 60],
        'neck' => ['label' => 'Cou', 'order' => 70],
        'full_body' => ['label' => 'Corps entier', 'order' => 80],
        'cardio' => ['label' => 'Cardio', 'order' => 90],
        'other' => ['label' => 'Autres / non classés', 'order' => 99],
        'none' => ['label' => 'Autres / non classés', 'order' => 99],
    ];

    public function label(?string $group): string
    {
        return self::GROUPS[$group ?? 'other']['label'] ?? ucfirst(str_replace('_', ' ', $group ?? 'other'));
    }

    public function order(?string $group): int
    {
        return self::GROUPS[$group ?? 'other']['order'] ?? 98;
    }
}
