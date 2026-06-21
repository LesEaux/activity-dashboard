<?php

namespace App\Repository;

use App\Entity\Activity;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Activity>
 */
class ActivityRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Activity::class);
    }

    public function findBetweenDates(\DateTimeImmutable $start, \DateTimeImmutable $end): array
    {
        return $this->createQueryBuilder('a')
            ->andWhere('a.startDate >= :start')
            ->andWhere('a.startDate <= :end')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->orderBy('a.startDate', 'DESC')
            ->getQuery()
            ->getResult();
    }

}
