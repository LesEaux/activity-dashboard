<?php

namespace App\Entity;

use App\Repository\PlannedTrainingSessionRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PlannedTrainingSessionRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_planned_session_external_id', columns: ['external_id'])]
#[ORM\Index(name: 'idx_planned_session_date', columns: ['scheduled_date'])]
class PlannedTrainingSession
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private string $externalId;

    #[ORM\Column(type: 'date_immutable')]
    private \DateTimeImmutable $scheduledDate;

    #[ORM\Column(type: 'time_immutable', nullable: true)]
    private ?\DateTimeImmutable $startTime = null;

    #[ORM\Column(length: 40)]
    private string $sport;

    #[ORM\Column(length: 80)]
    private string $sessionType;

    #[ORM\Column(length: 255)]
    private string $title;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    #[ORM\Column(nullable: true)]
    private ?int $plannedDurationMinutes = null;

    #[ORM\Column(nullable: true)]
    private ?float $plannedDistanceKm = null;

    #[ORM\Column(nullable: true)]
    private ?int $plannedElevationM = null;

    #[ORM\Column(nullable: true)]
    private ?int $rpe = null;

    #[ORM\Column(nullable: true)]
    private ?int $heartRateZone = null;

    #[ORM\Column]
    private array $exercises = [];

    #[ORM\Column]
    private array $targets = [];

    #[ORM\Column]
    private array $recovery = [];

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $coachNotes = null;

    #[ORM\Column]
    private array $rawData = [];

    #[ORM\Column]
    private bool $cancelled = false;

    #[ORM\Column]
    private bool $matchLocked = false;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $manualStatus = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $matchedSource = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $matchedExternalId = null;

    public function __construct(string $externalId) { $this->externalId = $externalId; }
    public function getId(): ?int { return $this->id; }
    public function getExternalId(): string { return $this->externalId; }
    public function getScheduledDate(): \DateTimeImmutable { return $this->scheduledDate; }
    public function setScheduledDate(\DateTimeImmutable $value): self { $this->scheduledDate = $value; return $this; }
    public function getStartTime(): ?\DateTimeImmutable { return $this->startTime; }
    public function setStartTime(?\DateTimeImmutable $value): self { $this->startTime = $value; return $this; }
    public function getSport(): string { return $this->sport; }
    public function setSport(string $value): self { $this->sport = $value; return $this; }
    public function getSessionType(): string { return $this->sessionType; }
    public function setSessionType(string $value): self { $this->sessionType = $value; return $this; }
    public function getTitle(): string { return $this->title; }
    public function setTitle(string $value): self { $this->title = $value; return $this; }
    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $value): self { $this->description = $value; return $this; }
    public function getPlannedDurationMinutes(): ?int { return $this->plannedDurationMinutes; }
    public function setPlannedDurationMinutes(?int $value): self { $this->plannedDurationMinutes = $value; return $this; }
    public function getPlannedDistanceKm(): ?float { return $this->plannedDistanceKm; }
    public function setPlannedDistanceKm(?float $value): self { $this->plannedDistanceKm = $value; return $this; }
    public function getPlannedElevationM(): ?int { return $this->plannedElevationM; }
    public function setPlannedElevationM(?int $value): self { $this->plannedElevationM = $value; return $this; }
    public function getRpe(): ?int { return $this->rpe; }
    public function setRpe(?int $value): self { $this->rpe = $value; return $this; }
    public function getHeartRateZone(): ?int { return $this->heartRateZone; }
    public function setHeartRateZone(?int $value): self { $this->heartRateZone = $value; return $this; }
    public function getExercises(): array { return $this->exercises; }
    public function setExercises(array $value): self { $this->exercises = $value; return $this; }
    public function getTargets(): array { return $this->targets; }
    public function setTargets(array $value): self { $this->targets = $value; return $this; }
    public function getRecovery(): array { return $this->recovery; }
    public function setRecovery(array $value): self { $this->recovery = $value; return $this; }
    public function getCoachNotes(): ?string { return $this->coachNotes; }
    public function setCoachNotes(?string $value): self { $this->coachNotes = $value; return $this; }
    public function setRawData(array $value): self { $this->rawData = $value; return $this; }
    public function isCancelled(): bool { return $this->cancelled; }
    public function setCancelled(bool $value): self { $this->cancelled = $value; return $this; }
    public function isMatchLocked(): bool { return $this->matchLocked; }
    public function setMatchLocked(bool $value): self { $this->matchLocked = $value; return $this; }
    public function getManualStatus(): ?string { return $this->manualStatus; }
    public function setManualStatus(?string $value): self { $this->manualStatus = $value; return $this; }
    public function getMatchedSource(): ?string { return $this->matchedSource; }
    public function setMatchedSource(?string $value): self { $this->matchedSource = $value; return $this; }
    public function getMatchedExternalId(): ?string { return $this->matchedExternalId; }
    public function setMatchedExternalId(?string $value): self { $this->matchedExternalId = $value; return $this; }
}
