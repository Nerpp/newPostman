<?php

namespace App\Service;

use App\Entity\AuditLog;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

class AuditLogger
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /** @param array<string, mixed>|null $metadata */
    public function log(?User $user, string $action, string $entityType, ?int $entityId = null, ?array $metadata = null): AuditLog
    {
        $log = (new AuditLog())
            ->setUser($user)
            ->setAction($action)
            ->setEntityType($entityType)
            ->setEntityId($entityId)
            ->setMetadata($metadata);

        $this->entityManager->persist($log);

        return $log;
    }
}
