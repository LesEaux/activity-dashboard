<?php

namespace App\Entity;

use App\Repository\HevyWorkoutRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: HevyWorkoutRepository::class)]
class HevyWorkout
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $hevyId = null;

    #[ORM\Column(length: 255)]
    private ?string $title = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $routineId = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $startTime = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $endTime = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column]
    private array $rawData = [];

    /**
     * @var Collection<int, HevyWorkoutExercise>
     */
    #[ORM\OneToMany(
        targetEntity: HevyWorkoutExercise::class,
        mappedBy: 'workout',
        cascade: ['persist', 'remove'],
        orphanRemoval: true
    )]
    private Collection $exercises;

    public function __construct()
    {
        $this->exercises = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getHevyId(): ?string
    {
        return $this->hevyId;
    }

    public function setHevyId(string $hevyId): static
    {
        $this->hevyId = $hevyId;

        return $this;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getRoutineId(): ?string
    {
        return $this->routineId;
    }

    public function setRoutineId(?string $routineId): static
    {
        $this->routineId = $routineId;

        return $this;
    }

    public function getStartTime(): ?\DateTimeImmutable
    {
        return $this->startTime;
    }

    public function setStartTime(?\DateTimeImmutable $startTime): static
    {
        $this->startTime = $startTime;

        return $this;
    }

    public function getEndTime(): ?\DateTimeImmutable
    {
        return $this->endTime;
    }

    public function setEndTime(?\DateTimeImmutable $endTime): static
    {
        $this->endTime = $endTime;

        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(?\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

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

    /**
     * @return Collection<int, HevyWorkoutExercise>
     */
    public function getExercises(): Collection
    {
        return $this->exercises;
    }

    public function addExercise(HevyWorkoutExercise $hevyWorkoutExercises): static
    {
        if (!$this->exercises->contains($hevyWorkoutExercises)) {
            $this->exercises->add($hevyWorkoutExercises);
            $hevyWorkoutExercises->setWorkout($this);
        }

        return $this;
    }

    public function removeExercise(HevyWorkoutExercise $hevyWorkoutExercises): static
    {
        if ($this->exercises->removeElement($hevyWorkoutExercises)) {
            // set the owning side to null (unless already changed)
            if ($hevyWorkoutExercises->getWorkout() === $this) {
                $hevyWorkoutExercises->setWorkout(null);
            }
        }

        return $this;
    }
}
