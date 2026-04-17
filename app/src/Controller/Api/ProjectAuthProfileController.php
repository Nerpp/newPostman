<?php

namespace App\Controller\Api;

use App\Dto\Api\ProjectAuthProfileUpsertRequest;
use App\Entity\Project;
use App\Entity\ProjectAuthProfile;
use App\Entity\User;
use App\Repository\ProjectAuthProfileRepository;
use App\Security\Voter\ProjectVoter;
use App\Service\AuthConfigurationManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class ProjectAuthProfileController extends ApiController
{
    #[Route('/api/projects/{id}/auth-profiles', name: 'api_project_auth_profile_index', methods: ['GET'])]
    public function index(Project $project, ProjectAuthProfileRepository $repository): JsonResponse
    {
        $this->denyAccessUnlessGranted(ProjectVoter::VIEW, $project);

        $items = array_map([$this, 'serializeAuthProfile'], $repository->findByProject($project));

        return $this->successResponse($items, meta: ['count' => \count($items)]);
    }

    #[Route('/api/projects/{id}/auth-profiles', name: 'api_project_auth_profile_create', methods: ['POST'])]
    public function create(
        Project $project,
        Request $request,
        #[CurrentUser] User $user,
        ValidatorInterface $validator,
        AuthConfigurationManager $authConfigurationManager,
        EntityManagerInterface $entityManager,
    ): JsonResponse {
        $this->denyAccessUnlessGranted(ProjectVoter::MANAGE_CONTENT, $project);

        try {
            $payload = $this->decodeRequest($request);
            $dto = $this->hydrateDto($payload, null, $authConfigurationManager);
        } catch (\InvalidArgumentException $exception) {
            return $this->badRequest($exception->getMessage());
        }

        $violations = $validator->validate($dto);
        if (0 !== \count($violations)) {
            return $this->validationErrorResponse($violations);
        }

        try {
            $config = $this->prepareConfig($dto, null, $payload, $authConfigurationManager);
        } catch (\InvalidArgumentException $exception) {
            return $this->badRequest($exception->getMessage());
        }

        $prepared = $authConfigurationManager->prepareForStorage($config);

        $profile = (new ProjectAuthProfile())
            ->setProject($project)
            ->setName((string) $dto->name)
            ->setType((string) $dto->type)
            ->setDescription($dto->description ?: null)
            ->setConfigEncrypted((string) $prepared['encrypted'])
            ->setConfigPreview($prepared['preview'])
            ->setCreatedBy($user)
            ->setUpdatedBy($user);

        $entityManager->persist($profile);
        $entityManager->flush();

        return $this->successResponse($this->serializeAuthProfile($profile), Response::HTTP_CREATED);
    }

    #[Route('/api/auth-profiles/{id}', name: 'api_auth_profile_show', methods: ['GET'])]
    public function show(ProjectAuthProfile $profile): JsonResponse
    {
        $this->denyAccessUnlessGranted(ProjectVoter::VIEW, $profile->getProject());

        return $this->successResponse($this->serializeAuthProfile($profile));
    }

    #[Route('/api/auth-profiles/{id}', name: 'api_auth_profile_update', methods: ['PATCH'])]
    public function update(
        ProjectAuthProfile $profile,
        Request $request,
        #[CurrentUser] User $user,
        ValidatorInterface $validator,
        AuthConfigurationManager $authConfigurationManager,
        EntityManagerInterface $entityManager,
    ): JsonResponse {
        $this->denyAccessUnlessGranted(ProjectVoter::MANAGE_CONTENT, $profile->getProject());

        try {
            $payload = $this->decodeRequest($request);
            $dto = $this->hydrateDto($payload, $profile, $authConfigurationManager);
        } catch (\InvalidArgumentException $exception) {
            return $this->badRequest($exception->getMessage());
        }

        $violations = $validator->validate($dto);
        if (0 !== \count($violations)) {
            return $this->validationErrorResponse($violations);
        }

        try {
            $config = $this->prepareConfig($dto, $profile, $payload, $authConfigurationManager);
        } catch (\InvalidArgumentException $exception) {
            return $this->badRequest($exception->getMessage());
        }

        $prepared = $authConfigurationManager->prepareForStorage($config);

        $profile
            ->setName((string) $dto->name)
            ->setType((string) $dto->type)
            ->setDescription($dto->description ?: null)
            ->setConfigEncrypted((string) $prepared['encrypted'])
            ->setConfigPreview($prepared['preview'])
            ->setUpdatedBy($user);

        $entityManager->flush();

        return $this->successResponse($this->serializeAuthProfile($profile));
    }

    #[Route('/api/auth-profiles/{id}', name: 'api_auth_profile_delete', methods: ['DELETE'])]
    public function delete(ProjectAuthProfile $profile, EntityManagerInterface $entityManager): JsonResponse
    {
        $this->denyAccessUnlessGranted(ProjectVoter::MANAGE_CONTENT, $profile->getProject());

        $entityManager->remove($profile);
        $entityManager->flush();

        return $this->noContentResponse();
    }

    private function hydrateDto(array $payload, ?ProjectAuthProfile $existing, AuthConfigurationManager $authConfigurationManager): ProjectAuthProfileUpsertRequest
    {
        $dto = new ProjectAuthProfileUpsertRequest();
        $dto->name = array_key_exists('name', $payload) ? trim((string) $payload['name']) : $existing?->getName();
        $dto->type = array_key_exists('type', $payload)
            ? strtolower(trim((string) $payload['type']))
            : $existing?->getType();
        $dto->description = array_key_exists('description', $payload)
            ? trim((string) $payload['description'])
            : $existing?->getDescription();

        if (array_key_exists('config', $payload)) {
            $configPayload = $payload['config'];
            if (\is_array($configPayload) && !array_key_exists('type', $configPayload) && null !== $dto->type) {
                $configPayload['type'] = $dto->type;
            }

            $dto->config = $authConfigurationManager->normalizeReusableConfig($configPayload, 'config');
        }

        return $dto;
    }

    /**
     * @return array<string, mixed>
     */
    private function prepareConfig(
        ProjectAuthProfileUpsertRequest $dto,
        ?ProjectAuthProfile $existing,
        array $payload,
        AuthConfigurationManager $authConfigurationManager,
    ): array {
        $payloadHasConfig = array_key_exists('config', $payload);
        $existingConfig = $existing instanceof ProjectAuthProfile
            ? $authConfigurationManager->decrypt($existing->getConfigEncrypted())
            : null;

        if ($existing instanceof ProjectAuthProfile && !$payloadHasConfig) {
            if ($dto->type !== $existing->getType()) {
                throw new \InvalidArgumentException('Field "config" is required when changing the auth profile type.');
            }

            if (null === $existingConfig) {
                throw new \InvalidArgumentException('The existing auth profile configuration is incomplete.');
            }

            return $existingConfig;
        }

        $config = $authConfigurationManager->completeConfig($dto->config, $existingConfig, 'config');
        if (null === $config) {
            throw new \InvalidArgumentException('Field "config" is required.');
        }

        return $config;
    }

    /** @return array<string, mixed> */
    private function serializeAuthProfile(ProjectAuthProfile $profile): array
    {
        return [
            'id' => $profile->getId(),
            'projectId' => $profile->getProject()->getId(),
            'name' => $profile->getName(),
            'type' => $profile->getType(),
            'description' => $profile->getDescription(),
            'configPreview' => $profile->getConfigPreview(),
            'createdBy' => $profile->getCreatedBy()->getId(),
            'updatedBy' => $profile->getUpdatedBy()?->getId(),
            'createdAt' => $profile->getCreatedAt()->format(\DATE_ATOM),
            'updatedAt' => $profile->getUpdatedAt()->format(\DATE_ATOM),
        ];
    }
}
