<?php

namespace App\Repository;

use App\Entity\HevyWorkoutExercise;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<HevyWorkoutExercise>
 */
class HevyWorkoutExerciseRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, HevyWorkoutExercise::class);
    }

    public function findUsageSummary(): array
    {
        return $this->createQueryBuilder('exercise')
            ->select('exercise.exerciseTemplateId AS template_id')
            ->addSelect('MAX(exercise.title) AS title')
            ->addSelect('COUNT(exercise.id) AS frequency')
            ->andWhere('exercise.exerciseTemplateId IS NOT NULL')
            ->groupBy('exercise.exerciseTemplateId')
            ->orderBy('frequency', 'DESC')
            ->addOrderBy('title', 'ASC')
            ->getQuery()
            ->getArrayResult();
    }

    /** @return HevyWorkoutExercise[] */
    public function findHistoryForTemplate(string $templateId): array
    {
        return $this->createQueryBuilder('exercise')
            ->addSelect('workout', 'workoutSet')
            ->innerJoin('exercise.workout', 'workout')
            ->leftJoin('exercise.hevyWorkoutSets', 'workoutSet')
            ->andWhere('exercise.exerciseTemplateId = :templateId')
            ->setParameter('templateId', $templateId)
            ->orderBy('workout.startTime', 'ASC')
            ->addOrderBy('workoutSet.setIndex', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /** @return HevyWorkoutExercise[] */
    public function findAllHistoryWithDetails(): array
    {
        return $this->createQueryBuilder('exercise')
            ->addSelect('workout', 'workoutSet')
            ->innerJoin('exercise.workout', 'workout')
            ->leftJoin('exercise.hevyWorkoutSets', 'workoutSet')
            ->andWhere('exercise.exerciseTemplateId IS NOT NULL')
            ->orderBy('workout.startTime', 'ASC')
            ->addOrderBy('exercise.exerciseTemplateId', 'ASC')
            ->addOrderBy('workoutSet.setIndex', 'ASC')
            ->getQuery()
            ->getResult();
    }

    //    /**
    //     * @return HevyWorkoutExercise[] Returns an array of HevyWorkoutExercise objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('h')
    //            ->andWhere('h.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('h.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?HevyWorkoutExercise
    //    {
    //        return $this->createQueryBuilder('h')
    //            ->andWhere('h.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
