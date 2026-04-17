<?php

namespace App\Repository;

use App\Entity\CollectionEntity;
use App\Entity\CollectionFolder;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CollectionFolder>
 */
class CollectionFolderRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CollectionFolder::class);
    }

    /** @return list<CollectionFolder> */
    public function findByCollection(CollectionEntity $collection): array
    {
        return $this->createQueryBuilder('f')
            ->andWhere('f.collection = :collection')
            ->setParameter('collection', $collection)
            ->orderBy('f.sortOrder', 'ASC')
            ->addOrderBy('f.id', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
