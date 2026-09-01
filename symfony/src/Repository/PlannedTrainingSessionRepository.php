<?php

namespace App\Repository;

use App\Entity\PlannedTrainingSession;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<PlannedTrainingSession> */
class PlannedTrainingSessionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry) { parent::__construct($registry, PlannedTrainingSession::class); }

    /** @return PlannedTrainingSession[] */
    public function findBetween(\DateTimeImmutable $start, \DateTimeImmutable $end): array
    {
        return $this->createQueryBuilder('session')
            ->andWhere('session.scheduledDate BETWEEN :start AND :end')
            ->setParameter('start', $start)->setParameter('end', $end)
            ->orderBy('session.scheduledDate', 'ASC')->addOrderBy('session.startTime', 'ASC')
            ->getQuery()->getResult();
    }
}
