<?php

namespace App\Controller\Api;

use App\Dto\Api\CollectionFolderUpsertRequest;
use App\Dto\Api\CollectionUpsertRequest;
use App\Entity\CollectionEntity;
use App\Entity\CollectionFolder;
use App\Entity\Project;
use App\Repository\ApiRequestRepository;
use App\Repository\CollectionEntityRepository;
use App\Repository\CollectionFolderRepository;
use App\Security\Voter\ProjectVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class CollectionController extends ApiController
{
    #[Route('/api/projects/{id}/collections', name: 'api_project_collection_index', methods: ['GET'])]
    public function index(Project $project, CollectionEntityRepository $collectionRepository): JsonResponse
    {
        $this->denyAccessUnlessGranted(ProjectVoter::VIEW, $project);

        $items = array_map([$this, 'serializeCollection'], $collectionRepository->findByProject($project));

        return $this->successResponse($items, meta: ['count' => \count($items)]);
    }

    #[Route('/api/projects/{id}/collections', name: 'api_project_collection_create', methods: ['POST'])]
    public function create(
        Project $project,
        Request $request,
        ValidatorInterface $validator,
        EntityManagerInterface $entityManager,
    ): JsonResponse {
        $this->denyAccessUnlessGranted(ProjectVoter::MANAGE_CONTENT, $project);

        try {
            $payload = $this->decodeRequest($request);
        } catch (\InvalidArgumentException $exception) {
            return $this->badRequest($exception->getMessage());
        }

        $dto = new CollectionUpsertRequest();
        $dto->name = isset($payload['name']) ? trim((string) $payload['name']) : null;
        $dto->description = isset($payload['description']) ? trim((string) $payload['description']) : null;
        $dto->sortOrder = isset($payload['sortOrder']) ? (int) $payload['sortOrder'] : 0;

        $violations = $validator->validate($dto);
        if (0 !== \count($violations)) {
            return $this->validationErrorResponse($violations);
        }

        $collection = (new CollectionEntity())
            ->setProject($project)
            ->setName((string) $dto->name)
            ->setDescription($dto->description ?: null)
            ->setSortOrder($dto->sortOrder);

        $entityManager->persist($collection);
        $entityManager->flush();

        return $this->successResponse($this->serializeCollection($collection), Response::HTTP_CREATED);
    }

    #[Route('/api/collections/{id}', name: 'api_collection_show', methods: ['GET'])]
    public function show(
        CollectionEntity $collection,
        CollectionFolderRepository $folderRepository,
        ApiRequestRepository $apiRequestRepository,
    ): JsonResponse {
        $this->denyAccessUnlessGranted(ProjectVoter::VIEW, $collection->getProject());

        return $this->successResponse([
            ...$this->serializeCollection($collection),
            'folders' => array_map([$this, 'serializeFolder'], $folderRepository->findByCollection($collection)),
            'requests' => array_map([$this, 'serializeApiRequestSummary'], $apiRequestRepository->findByCollection($collection)),
        ]);
    }

    #[Route('/api/collections/{id}', name: 'api_collection_update', methods: ['PATCH'])]
    public function update(
        CollectionEntity $collection,
        Request $request,
        ValidatorInterface $validator,
        EntityManagerInterface $entityManager,
    ): JsonResponse {
        $this->denyAccessUnlessGranted(ProjectVoter::MANAGE_CONTENT, $collection->getProject());

        try {
            $payload = $this->decodeRequest($request);
        } catch (\InvalidArgumentException $exception) {
            return $this->badRequest($exception->getMessage());
        }

        $dto = new CollectionUpsertRequest();
        $dto->name = isset($payload['name']) ? trim((string) $payload['name']) : $collection->getName();
        $dto->description = array_key_exists('description', $payload) ? trim((string) $payload['description']) : $collection->getDescription();
        $dto->sortOrder = isset($payload['sortOrder']) ? (int) $payload['sortOrder'] : $collection->getSortOrder();

        $violations = $validator->validate($dto);
        if (0 !== \count($violations)) {
            return $this->validationErrorResponse($violations);
        }

        $collection
            ->setName((string) $dto->name)
            ->setDescription($dto->description ?: null)
            ->setSortOrder($dto->sortOrder);

        $entityManager->flush();

        return $this->successResponse($this->serializeCollection($collection));
    }

    #[Route('/api/collections/{id}', name: 'api_collection_delete', methods: ['DELETE'])]
    public function delete(CollectionEntity $collection, EntityManagerInterface $entityManager): JsonResponse
    {
        $this->denyAccessUnlessGranted(ProjectVoter::MANAGE_CONTENT, $collection->getProject());

        $entityManager->remove($collection);
        $entityManager->flush();

        return $this->noContentResponse();
    }

    #[Route('/api/collections/{id}/folders', name: 'api_collection_folder_index', methods: ['GET'])]
    public function folders(CollectionEntity $collection, CollectionFolderRepository $folderRepository): JsonResponse
    {
        $this->denyAccessUnlessGranted(ProjectVoter::VIEW, $collection->getProject());

        $items = array_map([$this, 'serializeFolder'], $folderRepository->findByCollection($collection));

        return $this->successResponse($items, meta: ['count' => \count($items)]);
    }

    #[Route('/api/collections/{id}/folders', name: 'api_collection_folder_create', methods: ['POST'])]
    public function createFolder(
        CollectionEntity $collection,
        Request $request,
        ValidatorInterface $validator,
        CollectionFolderRepository $folderRepository,
        EntityManagerInterface $entityManager,
    ): JsonResponse {
        $this->denyAccessUnlessGranted(ProjectVoter::MANAGE_CONTENT, $collection->getProject());

        try {
            $payload = $this->decodeRequest($request);
        } catch (\InvalidArgumentException $exception) {
            return $this->badRequest($exception->getMessage());
        }

        $dto = new CollectionFolderUpsertRequest();
        $dto->name = isset($payload['name']) ? trim((string) $payload['name']) : null;
        $dto->sortOrder = isset($payload['sortOrder']) ? (int) $payload['sortOrder'] : 0;
        $dto->parentId = isset($payload['parentId']) ? (int) $payload['parentId'] : null;

        $violations = $validator->validate($dto);
        if (0 !== \count($violations)) {
            return $this->validationErrorResponse($violations);
        }

        $parent = null;
        if (null !== $dto->parentId) {
            $parent = $folderRepository->find($dto->parentId);
            if (!$parent instanceof CollectionFolder || $parent->getCollection()->getId() !== $collection->getId()) {
                return $this->badRequest('Parent folder must belong to the same collection.');
            }
        }

        $folder = (new CollectionFolder())
            ->setCollection($collection)
            ->setParent($parent)
            ->setName((string) $dto->name)
            ->setSortOrder($dto->sortOrder);

        $entityManager->persist($folder);
        $entityManager->flush();

        return $this->successResponse($this->serializeFolder($folder), Response::HTTP_CREATED);
    }

    /** @return array<string, mixed> */
    private function serializeCollection(CollectionEntity $collection): array
    {
        return [
            'id' => $collection->getId(),
            'projectId' => $collection->getProject()->getId(),
            'name' => $collection->getName(),
            'description' => $collection->getDescription(),
            'sortOrder' => $collection->getSortOrder(),
            'createdAt' => $collection->getCreatedAt()->format(\DATE_ATOM),
            'updatedAt' => $collection->getUpdatedAt()->format(\DATE_ATOM),
        ];
    }

    /** @return array<string, mixed> */
    private function serializeFolder(CollectionFolder $folder): array
    {
        return [
            'id' => $folder->getId(),
            'collectionId' => $folder->getCollection()->getId(),
            'parentId' => $folder->getParent()?->getId(),
            'name' => $folder->getName(),
            'sortOrder' => $folder->getSortOrder(),
            'createdAt' => $folder->getCreatedAt()->format(\DATE_ATOM),
            'updatedAt' => $folder->getUpdatedAt()->format(\DATE_ATOM),
        ];
    }

    /** @return array<string, mixed> */
    private function serializeApiRequestSummary(\App\Entity\ApiRequest $apiRequest): array
    {
        return [
            'id' => $apiRequest->getId(),
            'folderId' => $apiRequest->getFolder()?->getId(),
            'name' => $apiRequest->getName(),
            'method' => $apiRequest->getMethod(),
            'url' => $apiRequest->getUrl(),
            'queryParamsCount' => \count($apiRequest->getQueryParams()),
            'updatedAt' => $apiRequest->getUpdatedAt()->format(\DATE_ATOM),
        ];
    }
}
