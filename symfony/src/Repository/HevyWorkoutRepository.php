<?php

namespace App\Repository;

use App\Entity\HevyWorkout;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<HevyWorkout>
 */
class HevyWorkoutRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, HevyWorkout::class);
    }

    /**
     * @return HevyWorkout[]
     */
    public function findRecentWithDetails(int $limit = 10): array
    {
        $ids = $this->createQueryBuilder('recentWorkout')
            ->select('recentWorkout.id')
            ->orderBy('recentWorkout.startTime', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getSingleColumnResult();

        if ($ids === []) {
            return [];
        }

        return $this->createQueryBuilder('workout')
            ->addSelect('exercise', 'workoutSet')
            ->leftJoin('workout.exercises', 'exercise')
            ->leftJoin('exercise.hevyWorkoutSets', 'workoutSet')
            ->andWhere('workout.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->orderBy('workout.startTime', 'DESC')
            ->addOrderBy('exercise.exerciseIndex', 'ASC')
            ->addOrderBy('workoutSet.setIndex', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return HevyWorkout[]
     */
    public function findBetweenWithDetails(
        \DateTimeImmutable $start,
        \DateTimeImmutable $end,
    ): array {
        return $this->createQueryBuilder('workout')
            ->addSelect('exercise', 'workoutSet')
            ->leftJoin('workout.exercises', 'exercise')
            ->leftJoin('exercise.hevyWorkoutSets', 'workoutSet')
            ->andWhere('workout.startTime BETWEEN :start AND :end')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->orderBy('workout.startTime', 'DESC')
            ->addOrderBy('exercise.exerciseIndex', 'ASC')
            ->addOrderBy('workoutSet.setIndex', 'ASC')
            ->getQuery()
            ->getResult();
    }

    //    /**
    //     * @return HevyWorkout[] Returns an array of HevyWorkout objects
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

    //    public function findOneBySomeField($value): ?HevyWorkout
    //    {
    //        return $this->createQueryBuilder('h')
    //            ->andWhere('h.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
