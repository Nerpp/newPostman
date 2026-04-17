<?php

namespace App\Repository;

use App\Entity\ApiRequest;
use App\Entity\ApiRequestVersion;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ApiRequestVersion>
 */
class ApiRequestVersionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ApiRequestVersion::class);
    }

    /** @return list<ApiRequestVersion> */
    public function findByApiRequest(ApiRequest $apiRequest): array
    {
        return $this->createQueryBuilder('v')
            ->andWhere('v.apiRequest = :apiRequest')
            ->setParameter('apiRequest', $apiRequest)
            ->orderBy('v.versionNumber', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function nextVersionNumber(ApiRequest $apiRequest): int
    {
        if (null === $apiRequest->getId()) {
            return 1;
        }

        $latest = $this->createQueryBuilder('v')
            ->select('MAX(v.versionNumber)')
            ->andWhere('v.apiRequest = :apiRequest')
            ->setParameter('apiRequest', $apiRequest)
            ->getQuery()
            ->getSingleScalarResult();

        return (int) $latest + 1;
    }
}
