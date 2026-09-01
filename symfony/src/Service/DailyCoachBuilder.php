<?php

namespace App\Service;

use App\Entity\PlannedTrainingSession;
use App\Repository\PlannedTrainingSessionRepository;

final class DailyCoachBuilder
{
    public function __construct(
        private readonly PlannedTrainingSessionRepository $plannedRepository,
        private readonly CrossTrainingAnalysisBuilder $crossTrainingBuilder,
        private readonly TrainingAdherenceBuilder $adherenceBuilder,
    ) {}

    public function build(?array $trainingAnalysis = null, ?array $adherence = null): array
    {
        $timezone = new \DateTimeZone('Europe/Paris');
        $today = new \DateTimeImmutable('today', $timezone);
        $tomorrow = $today->modify('+1 day');
        $todaySessions = $this->plannedRepository->findBetween($today, $today->setTime(23, 59, 59));
        $tomorrowSessions = $this->plannedRepository->findBetween($tomorrow, $tomorrow->setTime(23, 59, 59));
        $todaySessions = array_values(array_filter($todaySessions, static fn (PlannedTrainingSession $session): bool => !$session->isCancelled()));
        $tomorrowSessions = array_values(array_filter($tomorrowSessions, static fn (PlannedTrainingSession $session): bool => !$session->isCancelled()));
        $trainingAnalysis ??= $this->crossTrainingBuilder->build();
        $adherence ??= $this->adherenceBuilder->build();

        $zone = $trainingAnalysis['load']['zone']['key'];
        $ratio = $trainingAnalysis['load']['ratio'];
        $todayHard = $this->firstHardSession($todaySessions);
        $tomorrowLong = $this->firstLongRun($tomorrowSessions);
        $reasons = [];
        $alternatives = [];

        if ($todayHard && $tomorrowLong && $todayHard->getSport() === 'strength') {
            $reasons[] = sprintf('Une séance exigeante est prévue aujourd’hui avant « %s » demain.', $tomorrowLong->getTitle());
            $alternatives = ['30 à 40 min de mobilité', 'Haut du corps léger', 'Repos complet'];
            return $this->result('warning', 'Protège ta sortie de demain', 'Allège ou reporte la séance jambes prévue aujourd’hui.', $reasons, $alternatives, $todaySessions, $tomorrowSessions, $ratio);
        }

        if ($todayHard && in_array($zone, ['high', 'elevated'], true)) {
            $reasons[] = sprintf('Ton ratio de charge est de %s (%s).', $ratio ?? '—', $trainingAnalysis['load']['zone']['label']);
            if ($adherence['current_week']['missed'] > 0) $reasons[] = 'Une séance manquée ne doit pas être rattrapée au prix d’une surcharge.';
            $alternatives = ['Réduire le volume de 30 %', 'Rester en RPE 5–6', 'Récupération active'];
            return $this->result('warning', 'Séance à alléger', sprintf('Conserve « %s », mais réduis son intensité ou son volume.', $todayHard->getTitle()), $reasons, $alternatives, $todaySessions, $tomorrowSessions, $ratio);
        }

        if ($zone === 'high') {
            $reasons[] = sprintf('La charge aiguë dépasse nettement ta base chronique (ratio %s).', $ratio ?? '—');
            $alternatives = ['Repos', 'Marche facile', '20 à 30 min de mobilité'];
            return $this->result('danger', 'Récupération prioritaire', 'Évite une nouvelle charge exigeante aujourd’hui.', $reasons, $alternatives, $todaySessions, $tomorrowSessions, $ratio);
        }

        if ($trainingAnalysis['conflicts'] !== []) {
            $reasons[] = $trainingAnalysis['conflicts'][0]['message'];
            $alternatives = ['Footing très facile', 'Mobilité', 'Repos'];
            return $this->result('warning', 'Laisse récupérer les jambes', 'Choisis une séance légère aujourd’hui.', $reasons, $alternatives, $todaySessions, $tomorrowSessions, $ratio);
        }

        if ($todaySessions !== []) {
            $session = $todaySessions[0];
            $reasons[] = sprintf('La séance planifiée est à RPE %s.', $session->getRpe() ?? 'non renseigné');
            if ($zone === 'balanced') $reasons[] = 'Ta charge récente reste cohérente avec ta base chronique.';
            return $this->result('success', 'Suis la séance prévue', sprintf('Aujourd’hui : %s.', $session->getTitle()), $reasons, [], $todaySessions, $tomorrowSessions, $ratio, false);
        }

        if ($adherence['current_week']['missed'] > 0 && !in_array($zone, ['high', 'elevated'], true)) {
            $reasons[] = sprintf('%d séance(s) sont manquées cette semaine.', $adherence['current_week']['missed']);
            $alternatives = ['Reprogrammer une séance facile', 'Mobilité', 'Endurance en zone 2'];
            return $this->result('info', 'Créneau disponible', 'Tu peux reprogrammer une séance manquée, sans augmenter brutalement la charge.', $reasons, $alternatives, $todaySessions, $tomorrowSessions, $ratio);
        }

        $alternatives = $zone === 'low' ? ['Footing facile en zone 2', 'Renforcement léger', 'Mobilité'] : ['Récupération active', 'Marche', 'Mobilité'];
        $reasons[] = $zone === 'low' ? 'Ta charge est inférieure à ta base récente.' : 'Aucune séance ni conflit prioritaire n’est détecté.';
        return $this->result('info', 'Journée flexible', 'Adapte la journée à ton niveau de récupération ressenti.', $reasons, $alternatives, $todaySessions, $tomorrowSessions, $ratio);
    }

    private function firstHardSession(array $sessions): ?PlannedTrainingSession
    {
        foreach ($sessions as $session) if (($session->getRpe() ?? 0) >= 7 || ($session->getPlannedDurationMinutes() ?? 0) >= 120 || ($session->getPlannedDistanceKm() ?? 0) >= 15 || in_array($session->getSessionType(), ['lower_body', 'long_run', 'intervals'], true)) return $session;
        return null;
    }

    private function firstLongRun(array $sessions): ?PlannedTrainingSession
    {
        foreach ($sessions as $session) if (in_array($session->getSport(), ['trail', 'running'], true) && (($session->getPlannedDistanceKm() ?? 0) >= 15 || ($session->getPlannedDurationMinutes() ?? 0) >= 120 || ($session->getPlannedElevationM() ?? 0) >= 600)) return $session;
        return null;
    }

    private function result(string $type, string $title, string $recommendation, array $reasons, array $alternatives, array $today, array $tomorrow, ?float $ratio, bool $confirmation = true): array
    {
        return ['type' => $type, 'title' => $title, 'recommendation' => $recommendation, 'reasons' => $reasons, 'alternatives' => $alternatives, 'today_sessions' => array_map($this->sessionData(...), $today), 'tomorrow_sessions' => array_map($this->sessionData(...), $tomorrow), 'ratio' => $ratio, 'requires_confirmation' => $confirmation];
    }

    private function sessionData(PlannedTrainingSession $session): array
    {
        return [
            'id' => $session->getId(), 'title' => $session->getTitle(), 'sport' => $session->getSport(),
            'session_type' => $session->getSessionType(), 'time' => $session->getStartTime()?->format('H:i'),
            'rpe' => $session->getRpe(), 'duration_minutes' => $session->getPlannedDurationMinutes(),
            'distance_km' => $session->getPlannedDistanceKm(), 'elevation_m' => $session->getPlannedElevationM(),
            'description' => $session->getDescription(), 'coach_notes' => $session->getCoachNotes(),
            'exercises' => $session->getExercises(),
        ];
    }
}
