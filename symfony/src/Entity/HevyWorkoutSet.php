<?php

namespace App\Entity;

use App\Repository\HevyWorkoutSetRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: HevyWorkoutSetRepository::class)]
class HevyWorkoutSet
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'hevyWorkoutSets')]
    private ?HevyWorkoutExercise $exercise = null;

    #[ORM\Column]
    private ?int $setIndex = null;

    #[ORM\Column(length: 255)]
    private ?string $type = null;

    #[ORM\Column(nullable: true)]
    private ?float $weightKg = null;

    #[ORM\Column(nullable: true)]
    private ?int $reps = null;

    #[ORM\Column(nullable: true)]
    private ?float $distanceMeters = null;

    #[ORM\Column(nullable: true)]
    private ?int $durationSeconds = null;

    #[ORM\Column(nullable: true)]
    private ?float $rpe = null;

    #[ORM\Column]
    private array $rawData = [];

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getExercise(): ?HevyWorkoutExercise
    {
        return $this->exercise;
    }

    public function setExercise(?HevyWorkoutExercise $exercise): static
    {
        $this->exercise = $exercise;

        return $this;
    }

    public function getSetIndex(): ?int
    {
        return $this->setIndex;
    }

    public function setSetIndex(int $setIndex): static
    {
        $this->setIndex = $setIndex;

        return $this;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(string $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function getWeightKg(): ?float
    {
        return $this->weightKg;
    }

    public function setWeightKg(?float $weightKg): static
    {
        $this->weightKg = $weightKg;

        return $this;
    }

    public function getReps(): ?int
    {
        return $this->reps;
    }

    public function setReps(?int $reps): static
    {
        $this->reps = $reps;

        return $this;
    }

    public function getDistanceMeters(): ?float
    {
        return $this->distanceMeters;
    }

    public function setDistanceMeters(?float $distanceMeters): static
    {
        $this->distanceMeters = $distanceMeters;

        return $this;
    }

    public function getDurationSeconds(): ?int
    {
        return $this->durationSeconds;
    }

    public function setDurationSeconds(?int $durationSeconds): static
    {
        $this->durationSeconds = $durationSeconds;

        return $this;
    }

    public function getRpe(): ?float
    {
        return $this->rpe;
    }

    public function setRpe(?float $rpe): static
    {
        $this->rpe = $rpe;

        return $this;
    }

    public function getRawData(): array
    {
        return $this->rawData;
    }

    public function setRawData(array $rawData): static
    {
        $this->rawData = $rawData;

        return $this;
    }
}
