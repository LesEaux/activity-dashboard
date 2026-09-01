<?php

namespace App\Service;

use App\Entity\HevyExerciseTemplate;
use App\Repository\HevyExerciseTemplateRepository;
use Doctrine\ORM\EntityManagerInterface;

final class HevyExerciseCatalogImportService
{
    public function __construct(
        private readonly HevyApiClient $apiClient,
        private readonly HevyExerciseTemplateRepository $repository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function import(): int
    {
        $count = 0;

        foreach ($this->apiClient->getAllExerciseTemplates() as $data) {
            $id = (string) ($data['id'] ?? '');
            if ($id === '') {
                continue;
            }

            $template = $this->repository->find($id) ?? new HevyExerciseTemplate($id);
            $template
                ->setTitle((string) ($data['title'] ?? 'Exercice sans nom'))
                ->setPrimaryMuscleGroup((string) ($data['primary_muscle_group'] ?? 'other'))
                ->setSecondaryMuscleGroups((array) ($data['secondary_muscle_groups'] ?? []))
                ->setEquipment($data['equipment_category'] ?? $data['equipment'] ?? null)
                ->setExerciseType($data['type'] ?? null)
                ->setCustom((bool) ($data['is_custom'] ?? false))
                ->setRawData($data);

            $this->entityManager->persist($template);
            $count++;
        }

        $this->entityManager->flush();

        return $count;
    }
}
