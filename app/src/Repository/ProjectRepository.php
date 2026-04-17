<?php

namespace App\Repository;

use App\Entity\Project;
use App\Entity\Workspace;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Project>
 */
class ProjectRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Project::class);
    }

    /** @return Project[] */
    public function findByWorkspace(Workspace $workspace): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.workspace = :workspace')
            ->setParameter('workspace', $workspace)
            ->orderBy('p.id', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
