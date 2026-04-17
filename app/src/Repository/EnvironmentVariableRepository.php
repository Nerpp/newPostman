<?php

namespace App\Repository;

use App\Entity\Environment;
use App\Entity\EnvironmentVariable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<EnvironmentVariable>
 */
class EnvironmentVariableRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, EnvironmentVariable::class);
    }

    /** @return list<EnvironmentVariable> */
    public function findByEnvironment(Environment $environment): array
    {
        return $this->createQueryBuilder('v')
            ->andWhere('v.environment = :environment')
            ->setParameter('environment', $environment)
            ->orderBy('v.keyName', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
