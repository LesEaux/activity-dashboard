<?php

namespace App\Service;

use App\Entity\PlannedTrainingSession;

final class PlannedTrainingSessionEditor
{
    private const SPORTS = ['trail', 'running', 'strength', 'mobility', 'recovery', 'rest', 'cycling', 'hiking'];
    private const STATUSES = ['completed', 'partial', 'missed', 'future'];

    public function apply(PlannedTrainingSession $session, array $data): void
    {
        $date = $this->date((string) ($data['date'] ?? ''));
        $sport = (string) ($data['sport'] ?? '');
        $title = trim((string) ($data['title'] ?? ''));
        if (!in_array($sport, self::SPORTS, true)) throw new \InvalidArgumentException('Type de sport invalide.');
        if ($title === '') throw new \InvalidArgumentException('Le titre est obligatoire.');
        $rpe = $this->nullableInt($data['rpe'] ?? null);
        if ($rpe !== null && ($rpe < 1 || $rpe > 10)) throw new \InvalidArgumentException('Le RPE doit être compris entre 1 et 10.');
        $status = ($data['manual_status'] ?? '') !== '' ? (string) $data['manual_status'] : null;
        if ($status !== null && !in_array($status, self::STATUSES, true)) throw new \InvalidArgumentException('Statut manuel invalide.');
        [$source, $externalId] = $this->parseMatch((string) ($data['manual_match'] ?? ''));

        $session->setScheduledDate($date)
            ->setStartTime($this->time($data['start_time'] ?? null))
            ->setSport($sport)->setSessionType(trim((string) ($data['session_type'] ?? 'other')) ?: 'other')->setTitle($title)
            ->setDescription($this->nullableString($data['description'] ?? null))
            ->setPlannedDurationMinutes($this->nullableInt($data['planned_duration_minutes'] ?? null))
            ->setPlannedDistanceKm($this->nullableFloat($data['planned_distance_km'] ?? null))
            ->setPlannedElevationM($this->nullableInt($data['planned_elevation_m'] ?? null))->setRpe($rpe)
            ->setHeartRateZone($this->nullableInt($data['heart_rate_zone'] ?? null))
            ->setCoachNotes($this->nullableString($data['coach_notes'] ?? null))->setCancelled(isset($data['cancelled']))
            ->setMatchLocked(isset($data['match_locked']))->setManualStatus($status)
            ->setMatchedSource($source)->setMatchedExternalId($externalId);
    }

    public function move(PlannedTrainingSession $session, string $date, ?string $time): void
    {
        $session->setScheduledDate($this->date($date))->setStartTime($this->time($time));
    }

    private function date(string $value): \DateTimeImmutable
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if (!$date || $date->format('Y-m-d') !== $value) throw new \InvalidArgumentException('Date invalide.');
        return $date;
    }

    private function time(mixed $value): ?\DateTimeImmutable
    {
        if ($value === null || $value === '') return null;
        $time = \DateTimeImmutable::createFromFormat('!H:i', (string) $value);
        if (!$time || $time->format('H:i') !== $value) throw new \InvalidArgumentException('Heure invalide.');
        return $time;
    }

    private function parseMatch(string $value): array
    {
        if ($value === '') return [null, null];
        $parts = explode('|', $value, 2);
        if (count($parts) !== 2 || !in_array($parts[0], ['strava', 'hevy'], true) || $parts[1] === '') throw new \InvalidArgumentException('Correspondance manuelle invalide.');
        return $parts;
    }

    private function nullableString(mixed $value): ?string { $value = trim((string) $value); return $value === '' ? null : $value; }
    private function nullableInt(mixed $value): ?int { return $value === null || $value === '' ? null : (int) $value; }
    private function nullableFloat(mixed $value): ?float { return $value === null || $value === '' ? null : (float) str_replace(',', '.', (string) $value); }
}
