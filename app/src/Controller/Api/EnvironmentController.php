<?php

namespace App\Controller\Api;

use App\Dto\Api\EnvironmentUpsertRequest;
use App\Dto\Api\EnvironmentVariableUpsertRequest;
use App\Entity\Environment;
use App\Entity\EnvironmentVariable;
use App\Entity\Workspace;
use App\Repository\EnvironmentRepository;
use App\Repository\EnvironmentVariableRepository;
use App\Security\Voter\WorkspaceVoter;
use App\Service\EnvironmentVariableSecretManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class EnvironmentController extends ApiController
{
    #[Route('/api/workspaces/{id}/environments', name: 'api_workspace_environment_index', methods: ['GET'])]
    public function index(Workspace $workspace, EnvironmentRepository $environmentRepository): JsonResponse
    {
        $this->denyAccessUnlessGranted(WorkspaceVoter::VIEW, $workspace);

        $items = array_map([$this, 'serializeEnvironment'], $environmentRepository->findByWorkspace($workspace));

        return $this->successResponse($items, meta: ['count' => \count($items)]);
    }

    #[Route('/api/workspaces/{id}/environments', name: 'api_workspace_environment_create', methods: ['POST'])]
    public function create(
        Workspace $workspace,
        Request $request,
        ValidatorInterface $validator,
        EntityManagerInterface $entityManager,
    ): JsonResponse {
        $this->denyAccessUnlessGranted(WorkspaceVoter::MANAGE, $workspace);

        try {
            $payload = $this->decodeRequest($request);
        } catch (\InvalidArgumentException $exception) {
            return $this->badRequest($exception->getMessage());
        }

        $dto = new EnvironmentUpsertRequest();
        $dto->name = isset($payload['name']) ? trim((string) $payload['name']) : null;
        $dto->description = isset($payload['description']) ? trim((string) $payload['description']) : null;

        $violations = $validator->validate($dto);
        if (0 !== \count($violations)) {
            return $this->validationErrorResponse($violations);
        }

        $environment = (new Environment())
            ->setWorkspace($workspace)
            ->setName((string) $dto->name)
            ->setDescription($dto->description ?: null);

        $entityManager->persist($environment);
        $entityManager->flush();

        return $this->successResponse($this->serializeEnvironment($environment), Response::HTTP_CREATED);
    }

    #[Route('/api/environments/{id}', name: 'api_environment_show', methods: ['GET'])]
    public function show(Environment $environment, EnvironmentVariableRepository $variableRepository): JsonResponse
    {
        $this->denyAccessUnlessGranted(WorkspaceVoter::VIEW, $environment->getWorkspace());

        return $this->successResponse([
            ...$this->serializeEnvironment($environment),
            'variables' => array_map([$this, 'serializeVariable'], $variableRepository->findByEnvironment($environment)),
        ]);
    }

    #[Route('/api/environments/{id}', name: 'api_environment_update', methods: ['PATCH'])]
    public function update(
        Environment $environment,
        Request $request,
        ValidatorInterface $validator,
        EntityManagerInterface $entityManager,
    ): JsonResponse {
        $this->denyAccessUnlessGranted(WorkspaceVoter::MANAGE, $environment->getWorkspace());

        try {
            $payload = $this->decodeRequest($request);
        } catch (\InvalidArgumentException $exception) {
            return $this->badRequest($exception->getMessage());
        }

        $dto = new EnvironmentUpsertRequest();
        $dto->name = isset($payload['name']) ? trim((string) $payload['name']) : $environment->getName();
        $dto->description = array_key_exists('description', $payload) ? trim((string) $payload['description']) : $environment->getDescription();

        $violations = $validator->validate($dto);
        if (0 !== \count($violations)) {
            return $this->validationErrorResponse($violations);
        }

        $environment
            ->setName((string) $dto->name)
            ->setDescription($dto->description ?: null);

        $entityManager->flush();

        return $this->successResponse($this->serializeEnvironment($environment));
    }

    #[Route('/api/environments/{id}', name: 'api_environment_delete', methods: ['DELETE'])]
    public function delete(Environment $environment, EntityManagerInterface $entityManager): JsonResponse
    {
        $this->denyAccessUnlessGranted(WorkspaceVoter::MANAGE, $environment->getWorkspace());

        $entityManager->remove($environment);
        $entityManager->flush();

        return $this->noContentResponse();
    }

    #[Route('/api/environments/{id}/variables', name: 'api_environment_variable_index', methods: ['GET'])]
    public function variables(Environment $environment, EnvironmentVariableRepository $variableRepository): JsonResponse
    {
        $this->denyAccessUnlessGranted(WorkspaceVoter::VIEW, $environment->getWorkspace());

        $items = array_map([$this, 'serializeVariable'], $variableRepository->findByEnvironment($environment));

        return $this->successResponse($items, meta: ['count' => \count($items)]);
    }

    #[Route('/api/environments/{id}/variables', name: 'api_environment_variable_create', methods: ['POST'])]
    public function createVariable(
        Environment $environment,
        Request $request,
        ValidatorInterface $validator,
        EnvironmentVariableRepository $variableRepository,
        EnvironmentVariableSecretManager $secretManager,
        EntityManagerInterface $entityManager,
    ): JsonResponse {
        $this->denyAccessUnlessGranted(WorkspaceVoter::MANAGE, $environment->getWorkspace());

        try {
            $payload = $this->decodeRequest($request);
        } catch (\InvalidArgumentException $exception) {
            return $this->badRequest($exception->getMessage());
        }

        $dto = $this->hydrateVariableDto($payload);
        $violations = $validator->validate($dto);
        if (0 !== \count($violations)) {
            return $this->validationErrorResponse($violations);
        }

        if (null !== $variableRepository->findOneBy(['environment' => $environment, 'keyName' => $dto->keyName])) {
            return $this->badRequest('Variable key already exists in this environment.');
        }

        $variable = (new EnvironmentVariable())
            ->setEnvironment($environment)
            ->setKeyName((string) $dto->keyName)
            ->setIsSecret($dto->isSecret)
            ->setEnabled($dto->enabled);
        $secretManager->store($variable, $dto->value, $dto->isSecret);

        $entityManager->persist($variable);
        $entityManager->flush();

        return $this->successResponse($this->serializeVariable($variable), Response::HTTP_CREATED);
    }

    private function hydrateVariableDto(array $payload, ?EnvironmentVariable $variable = null): EnvironmentVariableUpsertRequest
    {
        $dto = new EnvironmentVariableUpsertRequest();
        $dto->keyName = isset($payload['keyName']) ? strtoupper(trim((string) $payload['keyName'])) : $variable?->getKeyName();
        $dto->value = array_key_exists('value', $payload) ? (($payload['value'] === null) ? null : (string) $payload['value']) : $variable?->getValue();
        $dto->isSecret = isset($payload['isSecret']) ? (bool) $payload['isSecret'] : ($variable?->isSecret() ?? false);
        $dto->enabled = isset($payload['enabled']) ? (bool) $payload['enabled'] : ($variable?->isEnabled() ?? true);

        return $dto;
    }

    /** @return array<string, mixed> */
    private function serializeEnvironment(Environment $environment): array
    {
        return [
            'id' => $environment->getId(),
            'workspaceId' => $environment->getWorkspace()->getId(),
            'name' => $environment->getName(),
            'description' => $environment->getDescription(),
            'createdAt' => $environment->getCreatedAt()->format(\DATE_ATOM),
            'updatedAt' => $environment->getUpdatedAt()->format(\DATE_ATOM),
        ];
    }

    /** @return array<string, mixed> */
    private function serializeVariable(EnvironmentVariable $variable): array
    {
        return [
            'id' => $variable->getId(),
            'environmentId' => $variable->getEnvironment()->getId(),
            'keyName' => $variable->getKeyName(),
            'value' => $variable->isSecret() ? null : $variable->getValue(),
            'hasValue' => $variable->isSecret() ? null !== $variable->getEncryptedValue() : null !== $variable->getValue(),
            'isSecret' => $variable->isSecret(),
            'enabled' => $variable->isEnabled(),
            'createdAt' => $variable->getCreatedAt()->format(\DATE_ATOM),
            'updatedAt' => $variable->getUpdatedAt()->format(\DATE_ATOM),
        ];
    }
}
