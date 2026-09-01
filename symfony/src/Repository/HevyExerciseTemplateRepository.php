<?php

namespace App\Repository;

use App\Entity\HevyExerciseTemplate;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<HevyExerciseTemplate> */
final class HevyExerciseTemplateRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, HevyExerciseTemplate::class);
    }
}
