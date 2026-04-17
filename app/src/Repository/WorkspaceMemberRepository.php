<?php

namespace App\Repository;

use App\Entity\User;
use App\Entity\Workspace;
use App\Entity\WorkspaceMember;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<WorkspaceMember>
 */
class WorkspaceMemberRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, WorkspaceMember::class);
    }

    public function findOneByWorkspaceAndUser(Workspace $workspace, User $user): ?WorkspaceMember
    {
        return $this->findOneBy([
            'workspace' => $workspace,
            'user' => $user,
        ]);
    }

    /** @return WorkspaceMember[] */
    public function findByWorkspace(Workspace $workspace): array
    {
        return $this->createQueryBuilder('wm')
            ->innerJoin('wm.user', 'u')
            ->addSelect('u')
            ->andWhere('wm.workspace = :workspace')
            ->setParameter('workspace', $workspace)
            ->orderBy('wm.id', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
