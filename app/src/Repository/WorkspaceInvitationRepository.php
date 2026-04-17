<?php

namespace App\Repository;

use App\Entity\Workspace;
use App\Entity\WorkspaceInvitation;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<WorkspaceInvitation>
 */
class WorkspaceInvitationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, WorkspaceInvitation::class);
    }

    /** @return WorkspaceInvitation[] */
    public function findByWorkspace(Workspace $workspace): array
    {
        return $this->createQueryBuilder('wi')
            ->leftJoin('wi.workspaceInvitationProjects', 'wip')
            ->addSelect('wip')
            ->leftJoin('wip.project', 'p')
            ->addSelect('p')
            ->andWhere('wi.workspace = :workspace')
            ->setParameter('workspace', $workspace)
            ->orderBy('wi.id', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
