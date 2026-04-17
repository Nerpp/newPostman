<?php

namespace App\Repository;

use App\Entity\ApiRequest;
use App\Entity\CollectionEntity;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ApiRequest>
 */
class ApiRequestRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ApiRequest::class);
    }

    /** @return list<ApiRequest> */
    public function findByCollection(CollectionEntity $collection): array
    {
        return $this->createQueryBuilder('r')
            ->andWhere('r.collection = :collection')
            ->setParameter('collection', $collection)
            ->orderBy('r.id', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
