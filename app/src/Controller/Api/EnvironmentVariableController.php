<?php

namespace App\Controller\Api;

use App\Dto\Api\EnvironmentVariableUpsertRequest;
use App\Entity\EnvironmentVariable;
use App\Repository\EnvironmentVariableRepository;
use App\Security\Voter\WorkspaceVoter;
use App\Service\EnvironmentVariableSecretManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class EnvironmentVariableController extends ApiController
{
    #[Route('/api/environment-variables/{id}', name: 'api_environment_variable_show', methods: ['GET'])]
    public function show(EnvironmentVariable $variable): JsonResponse
    {
        $this->denyAccessUnlessGranted(WorkspaceVoter::VIEW, $variable->getEnvironment()->getWorkspace());

        return $this->successResponse($this->serializeVariable($variable));
    }

    #[Route('/api/environment-variables/{id}', name: 'api_environment_variable_update', methods: ['PATCH'])]
    public function update(
        EnvironmentVariable $variable,
        Request $request,
        ValidatorInterface $validator,
        EnvironmentVariableRepository $variableRepository,
        EnvironmentVariableSecretManager $secretManager,
        EntityManagerInterface $entityManager,
    ): JsonResponse {
        $this->denyAccessUnlessGranted(WorkspaceVoter::MANAGE, $variable->getEnvironment()->getWorkspace());

        try {
            $payload = $this->decodeRequest($request);
        } catch (\InvalidArgumentException $exception) {
            return $this->badRequest($exception->getMessage());
        }

        $dto = new EnvironmentVariableUpsertRequest();
        $dto->keyName = isset($payload['keyName']) ? strtoupper(trim((string) $payload['keyName'])) : $variable->getKeyName();
        $dto->value = array_key_exists('value', $payload) ? (($payload['value'] === null) ? null : (string) $payload['value']) : $secretManager->reveal($variable);
        $dto->isSecret = isset($payload['isSecret']) ? (bool) $payload['isSecret'] : $variable->isSecret();
        $dto->enabled = isset($payload['enabled']) ? (bool) $payload['enabled'] : $variable->isEnabled();

        $violations = $validator->validate($dto);
        if (0 !== \count($violations)) {
            return $this->validationErrorResponse($violations);
        }

        $duplicate = $variableRepository->findOneBy([
            'environment' => $variable->getEnvironment(),
            'keyName' => $dto->keyName,
        ]);
        if ($duplicate instanceof EnvironmentVariable && $duplicate->getId() !== $variable->getId()) {
            return $this->badRequest('Variable key already exists in this environment.');
        }

        $variable
            ->setKeyName((string) $dto->keyName)
            ->setIsSecret($dto->isSecret)
            ->setEnabled($dto->enabled);
        $secretManager->store($variable, $dto->value, $dto->isSecret);

        $entityManager->flush();

        return $this->successResponse($this->serializeVariable($variable));
    }

    #[Route('/api/environment-variables/{id}', name: 'api_environment_variable_delete', methods: ['DELETE'])]
    public function delete(EnvironmentVariable $variable, EntityManagerInterface $entityManager): JsonResponse
    {
        $this->denyAccessUnlessGranted(WorkspaceVoter::MANAGE, $variable->getEnvironment()->getWorkspace());

        $entityManager->remove($variable);
        $entityManager->flush();

        return $this->noContentResponse();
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
