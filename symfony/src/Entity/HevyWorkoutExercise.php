<?php

namespace App\Entity;

use App\Repository\HevyWorkoutExerciseRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: HevyWorkoutExerciseRepository::class)]
class HevyWorkoutExercise
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'exercises')]
    private ?HevyWorkout $workout = null;

    #[ORM\Column]
    private ?int $exerciseIndex = null;

    #[ORM\Column(length: 255)]
    private ?string $title = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $notes = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $exerciseTemplateId = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $supersetId = null;

    #[ORM\Column]
    private array $rawData = [];

    /**
     * @var Collection<int, HevyWorkoutSet>
     */
    #[ORM\OneToMany(
        targetEntity: HevyWorkoutSet::class,
        mappedBy: 'exercise',
        cascade: ['persist', 'remove'],
        orphanRemoval: true
    )]
    private Collection $hevyWorkoutSets;

    public function __construct()
    {
        $this->hevyWorkoutSets = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getWorkout(): ?HevyWorkout
    {
        return $this->workout;
    }

    public function setWorkout(?HevyWorkout $workout): static
    {
        $this->workout = $workout;

        return $this;
    }

    public function getExerciseIndex(): ?int
    {
        return $this->exerciseIndex;
    }

    public function setExerciseIndex(int $exerciseIndex): static
    {
        $this->exerciseIndex = $exerciseIndex;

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

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): static
    {
        $this->notes = $notes;

        return $this;
    }

    public function getExerciseTemplateId(): ?string
    {
        return $this->exerciseTemplateId;
    }

    public function setExerciseTemplateId(?string $exerciseTemplateId): static
    {
        $this->exerciseTemplateId = $exerciseTemplateId;

        return $this;
    }

    public function getSupersetId(): ?string
    {
        return $this->supersetId;
    }

    public function setSupersetId(?string $supersetId): static
    {
        $this->supersetId = $supersetId;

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
     * @return Collection<int, HevyWorkoutSet>
     */
    public function getHevyWorkoutSets(): Collection
    {
        return $this->hevyWorkoutSets;
    }

    public function addSet(HevyWorkoutSet $hevyWorkoutSet): static
    {
        if (!$this->hevyWorkoutSets->contains($hevyWorkoutSet)) {
            $this->hevyWorkoutSets->add($hevyWorkoutSet);
            $hevyWorkoutSet->setExercise($this);
        }

        return $this;
    }

    public function removeSet(HevyWorkoutSet $hevyWorkoutSet): static
    {
        if ($this->hevyWorkoutSets->removeElement($hevyWorkoutSet)) {
            // set the owning side to null (unless already changed)
            if ($hevyWorkoutSet->getExercise() === $this) {
                $hevyWorkoutSet->setExercise(null);
            }
        }

        return $this;
    }
}
