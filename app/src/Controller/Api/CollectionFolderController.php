<?php

namespace App\Controller\Api;

use App\Dto\Api\CollectionFolderUpsertRequest;
use App\Entity\CollectionFolder;
use App\Repository\CollectionFolderRepository;
use App\Security\Voter\ProjectVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class CollectionFolderController extends ApiController
{
    #[Route('/api/folders/{id}', name: 'api_collection_folder_show', methods: ['GET'])]
    public function show(CollectionFolder $folder): JsonResponse
    {
        $this->denyAccessUnlessGranted(ProjectVoter::VIEW, $folder->getCollection()->getProject());

        return $this->successResponse($this->serializeFolder($folder));
    }

    #[Route('/api/folders/{id}', name: 'api_collection_folder_update', methods: ['PATCH'])]
    public function update(
        CollectionFolder $folder,
        Request $request,
        ValidatorInterface $validator,
        CollectionFolderRepository $folderRepository,
        EntityManagerInterface $entityManager,
    ): JsonResponse {
        $this->denyAccessUnlessGranted(ProjectVoter::MANAGE_CONTENT, $folder->getCollection()->getProject());

        try {
            $payload = $this->decodeRequest($request);
        } catch (\InvalidArgumentException $exception) {
            return $this->badRequest($exception->getMessage());
        }

        $dto = new CollectionFolderUpsertRequest();
        $dto->name = isset($payload['name']) ? trim((string) $payload['name']) : $folder->getName();
        $dto->sortOrder = isset($payload['sortOrder']) ? (int) $payload['sortOrder'] : $folder->getSortOrder();
        $dto->parentId = array_key_exists('parentId', $payload) ? (($payload['parentId'] === null) ? null : (int) $payload['parentId']) : $folder->getParent()?->getId();

        $violations = $validator->validate($dto);
        if (0 !== \count($violations)) {
            return $this->validationErrorResponse($violations);
        }

        $parent = null;
        if (null !== $dto->parentId) {
            $parent = $folderRepository->find($dto->parentId);
            if (!$parent instanceof CollectionFolder || $parent->getCollection()->getId() !== $folder->getCollection()->getId()) {
                return $this->badRequest('Parent folder must belong to the same collection.');
            }

            if ($parent->getId() === $folder->getId()) {
                return $this->badRequest('A folder cannot be its own parent.');
            }
        }

        $folder
            ->setName((string) $dto->name)
            ->setSortOrder($dto->sortOrder)
            ->setParent($parent);

        $entityManager->flush();

        return $this->successResponse($this->serializeFolder($folder));
    }

    #[Route('/api/folders/{id}', name: 'api_collection_folder_delete', methods: ['DELETE'])]
    public function delete(CollectionFolder $folder, EntityManagerInterface $entityManager): JsonResponse
    {
        $this->denyAccessUnlessGranted(ProjectVoter::MANAGE_CONTENT, $folder->getCollection()->getProject());

        $entityManager->remove($folder);
        $entityManager->flush();

        return $this->noContentResponse();
    }

    /** @return array<string, mixed> */
    private function serializeFolder(CollectionFolder $folder): array
    {
        return [
            'id' => $folder->getId(),
            'collectionId' => $folder->getCollection()->getId(),
            'projectId' => $folder->getCollection()->getProject()->getId(),
            'parentId' => $folder->getParent()?->getId(),
            'name' => $folder->getName(),
            'sortOrder' => $folder->getSortOrder(),
            'createdAt' => $folder->getCreatedAt()->format(\DATE_ATOM),
            'updatedAt' => $folder->getUpdatedAt()->format(\DATE_ATOM),
        ];
    }
}
