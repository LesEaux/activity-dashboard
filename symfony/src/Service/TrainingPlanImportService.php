<?php

namespace App\Service;

use App\Entity\PlannedTrainingSession;
use App\Repository\PlannedTrainingSessionRepository;
use Doctrine\ORM\EntityManagerInterface;

final class TrainingPlanImportService
{
    private const SPORTS = ['trail', 'running', 'strength', 'mobility', 'recovery', 'rest', 'cycling', 'hiking'];

    public function __construct(
        private readonly PlannedTrainingSessionRepository $repository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function import(string $json): array
    {
        try {
            $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new \InvalidArgumentException('Le fichier JSON est invalide : '.$exception->getMessage());
        }

        if (($data['schema_version'] ?? null) !== '1.0') throw new \InvalidArgumentException('schema_version doit être égal à "1.0".');
        if (!isset($data['sessions']) || !is_array($data['sessions'])) throw new \InvalidArgumentException('La propriété sessions doit être un tableau.');
        if (count($data['sessions']) > 1000) throw new \InvalidArgumentException('Le fichier dépasse la limite de 1 000 séances.');

        $seenIds = [];
        $validated = [];
        foreach ($data['sessions'] as $index => $sessionData) {
            $validated[] = $this->validateSession($sessionData, $index + 1, $seenIds);
        }

        $created = 0; $updated = 0;
        foreach ($validated as $sessionData) {
            $session = $this->repository->findOneBy(['externalId' => $sessionData['external_id']]);
            if ($session === null) { $session = new PlannedTrainingSession($sessionData['external_id']); $created++; } else { $updated++; }

            $intensity = $sessionData['intensity'] ?? [];
            $session
                ->setScheduledDate(new \DateTimeImmutable($sessionData['date']))
                ->setStartTime(isset($sessionData['start_time']) && $sessionData['start_time'] !== null ? new \DateTimeImmutable($sessionData['start_time']) : null)
                ->setSport($sessionData['sport'])->setSessionType($sessionData['session_type'])->setTitle($sessionData['title'])
                ->setDescription($sessionData['description'] ?? null)
                ->setPlannedDurationMinutes($sessionData['planned_duration_minutes'] ?? null)
                ->setPlannedDistanceKm(isset($sessionData['planned_distance_km']) ? (float) $sessionData['planned_distance_km'] : null)
                ->setPlannedElevationM($sessionData['planned_elevation_m'] ?? null)
                ->setRpe($intensity['rpe'] ?? null)->setHeartRateZone($intensity['heart_rate_zone'] ?? null)
                ->setExercises($sessionData['exercises'] ?? [])->setTargets($sessionData['targets'] ?? [])
                ->setRecovery($sessionData['recovery'] ?? [])->setCoachNotes($sessionData['coach_notes'] ?? null)->setRawData($sessionData);
            $this->entityManager->persist($session);
        }
        $this->entityManager->flush();

        return ['created' => $created, 'updated' => $updated, 'total' => count($validated)];
    }

    private function validateSession(mixed $session, int $position, array &$seenIds): array
    {
        if (!is_array($session)) throw new \InvalidArgumentException(sprintf('Séance %d : objet attendu.', $position));
        foreach (['external_id', 'date', 'sport', 'session_type', 'title'] as $field) {
            if (!isset($session[$field]) || !is_string($session[$field]) || trim($session[$field]) === '') throw new \InvalidArgumentException(sprintf('Séance %d : champ "%s" manquant.', $position, $field));
        }
        if (isset($seenIds[$session['external_id']])) throw new \InvalidArgumentException(sprintf('Séance %d : external_id dupliqué.', $position));
        $seenIds[$session['external_id']] = true;
        if (!$this->isDate($session['date'], 'Y-m-d')) throw new \InvalidArgumentException(sprintf('Séance %d : date invalide.', $position));
        if (isset($session['start_time']) && $session['start_time'] !== null && !$this->isDate($session['start_time'], 'H:i')) throw new \InvalidArgumentException(sprintf('Séance %d : start_time invalide.', $position));
        if (!in_array($session['sport'], self::SPORTS, true)) throw new \InvalidArgumentException(sprintf('Séance %d : sport "%s" non autorisé.', $position, $session['sport']));
        $rpe = $session['intensity']['rpe'] ?? null;
        if ($rpe !== null && (!is_int($rpe) || $rpe < 1 || $rpe > 10)) throw new \InvalidArgumentException(sprintf('Séance %d : RPE doit être compris entre 1 et 10.', $position));
        if (isset($session['exercises']) && !is_array($session['exercises'])) throw new \InvalidArgumentException(sprintf('Séance %d : exercises doit être un tableau.', $position));

        return $session;
    }

    private function isDate(string $value, string $format): bool
    {
        $date = \DateTimeImmutable::createFromFormat('!'.$format, $value);
        return $date !== false && $date->format($format) === $value;
    }
}
