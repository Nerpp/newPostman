<?php

namespace App\Service;

use App\Entity\ApiRequest;
use App\Entity\ApiRequestVersion;
use App\Entity\User;
use App\Repository\ApiRequestVersionRepository;
use Doctrine\ORM\EntityManagerInterface;

class ApiRequestVersionManager
{
    public function __construct(
        private readonly ApiRequestVersionRepository $apiRequestVersionRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function createVersion(ApiRequest $apiRequest, User $user): ApiRequestVersion
    {
        $version = (new ApiRequestVersion())
            ->setApiRequest($apiRequest)
            ->setVersionNumber($this->apiRequestVersionRepository->nextVersionNumber($apiRequest))
            ->setSnapshot($this->buildSnapshot($apiRequest))
            ->setCreatedBy($user);

        $this->entityManager->persist($version);

        return $version;
    }

    /** @return array<string, mixed> */
    public function buildSnapshot(ApiRequest $apiRequest): array
    {
        return [
            'name' => $apiRequest->getName(),
            'method' => $apiRequest->getMethod(),
            'url' => $apiRequest->getUrl(),
            'description' => $apiRequest->getDescription(),
            'headers' => $apiRequest->getHeaders(),
            'queryParams' => $apiRequest->getQueryParams(),
            'body' => $apiRequest->getBody(),
            'authMode' => $apiRequest->getAuthMode(),
            'authProfileId' => $apiRequest->getAuthProfile()?->getId(),
            'authProfileName' => $apiRequest->getAuthProfile()?->getName(),
            'authOverridePreview' => $apiRequest->getAuthOverridePreview(),
            'authConfig' => $apiRequest->getAuthConfig(),
            'folderId' => $apiRequest->getFolder()?->getId(),
            'collectionId' => $apiRequest->getCollection()->getId(),
        ];
    }
}
