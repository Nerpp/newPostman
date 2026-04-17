<?php

namespace App\Repository;

use App\Entity\Project;
use App\Entity\ProjectMember;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ProjectMember>
 */
class ProjectMemberRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ProjectMember::class);
    }

    public function findOneByProjectAndUser(Project $project, User $user): ?ProjectMember
    {
        return $this->findOneBy([
            'project' => $project,
            'user' => $user,
        ]);
    }

    /** @return ProjectMember[] */
    public function findByProject(Project $project): array
    {
        return $this->createQueryBuilder('pm')
            ->innerJoin('pm.user', 'u')
            ->addSelect('u')
            ->andWhere('pm.project = :project')
            ->setParameter('project', $project)
            ->orderBy('pm.id', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
