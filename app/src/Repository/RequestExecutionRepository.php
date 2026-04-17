<?php

namespace App\Repository;

use App\Entity\ApiRequest;
use App\Entity\RequestExecution;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<RequestExecution>
 */
class RequestExecutionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, RequestExecution::class);
    }

    /** @return list<RequestExecution> */
    public function findByApiRequest(ApiRequest $apiRequest): array
    {
        return $this->createQueryBuilder('e')
            ->andWhere('e.apiRequest = :apiRequest')
            ->setParameter('apiRequest', $apiRequest)
            ->orderBy('e.executedAt', 'DESC')
            ->addOrderBy('e.id', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
