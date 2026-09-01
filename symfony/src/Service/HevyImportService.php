<?php

namespace App\Service;

use App\Entity\HevyWorkout;
use App\Entity\HevyWorkoutExercise;
use App\Entity\HevyWorkoutSet;
use App\Repository\HevyWorkoutRepository;
use Doctrine\ORM\EntityManagerInterface;

class HevyImportService
{
    public function __construct(
        private readonly HevyApiClient $hevyApiClient,
        private readonly HevyWorkoutRepository $hevyWorkoutRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function importLatestWorkouts(int $pageSize = 10): array
    {
        $workouts = $this->hevyApiClient->getAllWorkouts($pageSize);

        $created = 0;
        $updated = 0;

        foreach ($workouts as $workoutData) {
            $workout = $this->hevyWorkoutRepository->findOneBy([
                'hevyId' => $workoutData['id'],
            ]);

            if (!$workout) {
                $workout = new HevyWorkout();
                $workout->setHevyId($workoutData['id']);
                $created++;
            } else {
                $this->clearWorkoutExercises($workout);
                $updated++;
            }

            $workout
                ->setTitle($workoutData['title'] ?? '')
                ->setDescription($workoutData['description'] ?? null)
                ->setRoutineId($workoutData['routine_id'] ?? null)
                ->setStartTime(new \DateTimeImmutable($workoutData['start_time']))
                ->setEndTime(isset($workoutData['end_time']) ? new \DateTimeImmutable($workoutData['end_time']) : null)
                ->setUpdatedAt(isset($workoutData['updated_at']) ? new \DateTimeImmutable($workoutData['updated_at']) : null)
                ->setCreatedAt(isset($workoutData['created_at']) ? new \DateTimeImmutable($workoutData['created_at']) : null)
                ->setRawData($workoutData);

            foreach ($workoutData['exercises'] ?? [] as $exerciseData) {
                $exercise = new HevyWorkoutExercise();

                $exercise
                    ->setWorkout($workout)
                    ->setExerciseIndex((int) ($exerciseData['index'] ?? 0))
                    ->setTitle($exerciseData['title'] ?? '')
                    ->setNotes($exerciseData['notes'] ?? null)
                    ->setExerciseTemplateId($exerciseData['exercise_template_id'] ?? null)
                    ->setSupersetId($exerciseData['superset_id'] ?? null)
                    ->setRawData($exerciseData);

                foreach ($exerciseData['sets'] ?? [] as $setData) {
                    $set = new HevyWorkoutSet();

                    $set
                        ->setExercise($exercise)
                        ->setSetIndex((int) ($setData['index'] ?? 0))
                        ->setType($setData['type'] ?? 'normal')
                        ->setWeightKg(isset($setData['weight_kg']) ? (float) $setData['weight_kg'] : null)
                        ->setReps(isset($setData['reps']) ? (int) $setData['reps'] : null)
                        ->setDistanceMeters(isset($setData['distance_meters']) ? (float) $setData['distance_meters'] : null)
                        ->setDurationSeconds(isset($setData['duration_seconds']) ? (int) $setData['duration_seconds'] : null)
                        ->setRpe(isset($setData['rpe']) ? (float) $setData['rpe'] : null)
                        ->setRawData($setData);

                    $exercise->addSet($set);
                }

                $workout->addExercise($exercise);
            }

            $this->entityManager->persist($workout);
        }

        $this->entityManager->flush();

        return [
            'created' => $created,
            'updated' => $updated,
        ];
    }

    private function clearWorkoutExercises(HevyWorkout $workout): void
    {
        foreach ($workout->getExercises() as $exercise) {
            $this->entityManager->remove($exercise);
        }

        $this->entityManager->flush();
    }
}
