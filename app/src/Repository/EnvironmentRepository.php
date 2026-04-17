<?php

namespace App\Repository;

use App\Entity\Environment;
use App\Entity\Workspace;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Environment>
 */
class EnvironmentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Environment::class);
    }

    /** @return list<Environment> */
    public function findByWorkspace(Workspace $workspace): array
    {
        return $this->createQueryBuilder('e')
            ->andWhere('e.workspace = :workspace')
            ->setParameter('workspace', $workspace)
            ->orderBy('e.id', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
