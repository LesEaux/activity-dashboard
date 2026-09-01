<?php

namespace App\Entity;

use App\Repository\HevyExerciseTemplateRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: HevyExerciseTemplateRepository::class)]
class HevyExerciseTemplate
{
    #[ORM\Id]
    #[ORM\Column(length: 255)]
    private string $hevyId;

    #[ORM\Column(length: 255)]
    private string $title;

    #[ORM\Column(length: 80)]
    private string $primaryMuscleGroup = 'other';

    #[ORM\Column]
    private array $secondaryMuscleGroups = [];

    #[ORM\Column(length: 80, nullable: true)]
    private ?string $equipment = null;

    #[ORM\Column(length: 80, nullable: true)]
    private ?string $exerciseType = null;

    #[ORM\Column]
    private bool $custom = false;

    #[ORM\Column]
    private array $rawData = [];

    public function __construct(string $hevyId)
    {
        $this->hevyId = $hevyId;
    }

    public function getHevyId(): string { return $this->hevyId; }
    public function getTitle(): string { return $this->title; }
    public function setTitle(string $title): self { $this->title = $title; return $this; }
    public function getPrimaryMuscleGroup(): string { return $this->primaryMuscleGroup; }
    public function setPrimaryMuscleGroup(string $group): self { $this->primaryMuscleGroup = $group; return $this; }
    public function getSecondaryMuscleGroups(): array { return $this->secondaryMuscleGroups; }
    public function setSecondaryMuscleGroups(array $groups): self { $this->secondaryMuscleGroups = array_values($groups); return $this; }
    public function getEquipment(): ?string { return $this->equipment; }
    public function setEquipment(?string $equipment): self { $this->equipment = $equipment; return $this; }
    public function getExerciseType(): ?string { return $this->exerciseType; }
    public function setExerciseType(?string $type): self { $this->exerciseType = $type; return $this; }
    public function isCustom(): bool { return $this->custom; }
    public function setCustom(bool $custom): self { $this->custom = $custom; return $this; }
    public function getRawData(): array { return $this->rawData; }
    public function setRawData(array $rawData): self { $this->rawData = $rawData; return $this; }
}
