<?php

namespace App\Controller\Api;

use App\Dto\Api\ApiRequestUpsertRequest;
use App\Dto\Api\ExecuteApiRequestRequest;
use App\Entity\ApiRequest;
use App\Entity\ApiRequestVersion;
use App\Entity\CollectionEntity;
use App\Entity\CollectionFolder;
use App\Entity\Environment;
use App\Entity\ProjectAuthProfile;
use App\Entity\RequestExecution;
use App\Entity\User;
use App\Repository\ApiRequestRepository;
use App\Repository\ApiRequestVersionRepository;
use App\Repository\CollectionFolderRepository;
use App\Repository\EnvironmentRepository;
use App\Repository\ProjectAuthProfileRepository;
use App\Repository\RequestExecutionRepository;
use App\Security\Voter\ProjectVoter;
use App\Service\ApiRequestInputNormalizer;
use App\Service\ApiRequestExecutionService;
use App\Service\ApiRequestSecretManager;
use App\Service\ApiRequestVersionManager;
use App\Service\AuthConfigurationManager;
use App\Service\AuthProfileResolver;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class ApiRequestController extends ApiController
{
    #[Route('/api/collections/{id}/requests', name: 'api_collection_request_index', methods: ['GET'])]
    public function index(CollectionEntity $collection, ApiRequestRepository $apiRequestRepository): JsonResponse
    {
        $this->denyAccessUnlessGranted(ProjectVoter::VIEW, $collection->getProject());

        $items = array_map([$this, 'serializeApiRequest'], $apiRequestRepository->findByCollection($collection));

        return $this->successResponse($items, meta: ['count' => \count($items)]);
    }

    #[Route('/api/collections/{id}/requests', name: 'api_collection_request_create', methods: ['POST'])]
    public function create(
        CollectionEntity $collection,
        Request $request,
        #[CurrentUser] User $user,
        ValidatorInterface $validator,
        CollectionFolderRepository $folderRepository,
        ApiRequestInputNormalizer $inputNormalizer,
        ApiRequestSecretManager $secretManager,
        ProjectAuthProfileRepository $authProfileRepository,
        AuthConfigurationManager $authConfigurationManager,
        ApiRequestVersionManager $versionManager,
        EntityManagerInterface $entityManager,
    ): JsonResponse {
        $this->denyAccessUnlessGranted(ProjectVoter::MANAGE_CONTENT, $collection->getProject());

        try {
            $payload = $this->decodeRequest($request);
        } catch (\InvalidArgumentException $exception) {
            return $this->badRequest($exception->getMessage());
        }

        try {
            $dto = $this->hydrateApiRequestDto($payload, null, $inputNormalizer);
        } catch (\InvalidArgumentException $exception) {
            return $this->badRequest($exception->getMessage());
        }
        $violations = $validator->validate($dto);
        if (0 !== \count($violations)) {
            return $this->validationErrorResponse($violations);
        }

        $folder = $this->resolveFolder($dto->folderId, $collection, $folderRepository);
        if ($folder instanceof JsonResponse) {
            return $folder;
        }

        $preparedAuth = $this->prepareAuthState(
            $collection,
            $payload,
            $dto,
            null,
            $authProfileRepository,
            $authConfigurationManager,
            null,
        );
        if ($preparedAuth instanceof JsonResponse) {
            return $preparedAuth;
        }

        $preparedSecrets = $secretManager->prepareForPersistence($dto->headers, $dto->queryParams, $dto->body, null);

        $apiRequest = (new ApiRequest())
            ->setCollection($collection)
            ->setFolder($folder)
            ->setName((string) $dto->name)
            ->setMethod((string) $dto->method)
            ->setUrl((string) $dto->url)
            ->setDescription($dto->description ?: null)
            ->setHeaders($preparedSecrets['headers'])
            ->setQueryParams($preparedSecrets['queryParams'])
            ->setBody($preparedSecrets['body'])
            ->setAuthMode($preparedAuth['authMode'])
            ->setAuthProfile($preparedAuth['authProfile'])
            ->setAuthOverrideEncrypted($preparedAuth['authOverrideEncrypted'])
            ->setAuthOverridePreview($preparedAuth['authOverridePreview'])
            ->setAuthConfig($preparedAuth['authConfig'])
            ->setEncryptedSecrets($preparedSecrets['encryptedSecrets'])
            ->setCreatedBy($user)
            ->setUpdatedBy($user);

        $entityManager->persist($apiRequest);
        $versionManager->createVersion($apiRequest, $user);
        $entityManager->flush();

        return $this->successResponse($this->serializeApiRequest($apiRequest), Response::HTTP_CREATED);
    }

    #[Route('/api/requests/{id}', name: 'api_request_show', methods: ['GET'])]
    public function show(ApiRequest $apiRequest): JsonResponse
    {
        $this->denyAccessUnlessGranted(ProjectVoter::VIEW, $apiRequest->getCollection()->getProject());

        return $this->successResponse($this->serializeApiRequest($apiRequest));
    }

    #[Route('/api/requests/{id}', name: 'api_request_update', methods: ['PATCH'])]
    public function update(
        ApiRequest $apiRequest,
        Request $request,
        #[CurrentUser] User $user,
        ValidatorInterface $validator,
        CollectionFolderRepository $folderRepository,
        ApiRequestInputNormalizer $inputNormalizer,
        ApiRequestSecretManager $secretManager,
        ProjectAuthProfileRepository $authProfileRepository,
        AuthConfigurationManager $authConfigurationManager,
        AuthProfileResolver $authProfileResolver,
        ApiRequestVersionManager $versionManager,
        EntityManagerInterface $entityManager,
    ): JsonResponse {
        $this->denyAccessUnlessGranted(ProjectVoter::MANAGE_CONTENT, $apiRequest->getCollection()->getProject());

        try {
            $payload = $this->decodeRequest($request);
        } catch (\InvalidArgumentException $exception) {
            return $this->badRequest($exception->getMessage());
        }

        try {
            $dto = $this->hydrateApiRequestDto($payload, $apiRequest, $inputNormalizer);
        } catch (\InvalidArgumentException $exception) {
            return $this->badRequest($exception->getMessage());
        }
        $violations = $validator->validate($dto);
        if (0 !== \count($violations)) {
            return $this->validationErrorResponse($violations);
        }

        $folder = $this->resolveFolder($dto->folderId, $apiRequest->getCollection(), $folderRepository);
        if ($folder instanceof JsonResponse) {
            return $folder;
        }

        $before = $versionManager->buildSnapshot($apiRequest);
        $payloadHasHeaders = array_key_exists('headers', $payload);
        $payloadHasQueryParams = array_key_exists('queryParams', $payload) || array_key_exists('queryParameters', $payload);
        $payloadHasBody = array_key_exists('body', $payload);
        $existingRaw = $secretManager->reveal($apiRequest);
        $preparedAuth = $this->prepareAuthState(
            $apiRequest->getCollection(),
            $payload,
            $dto,
            $apiRequest,
            $authProfileRepository,
            $authConfigurationManager,
            $authProfileResolver,
        );
        if ($preparedAuth instanceof JsonResponse) {
            return $preparedAuth;
        }
        $preparedSecrets = $secretManager->prepareForPersistence(
            $payloadHasHeaders ? $dto->headers : $existingRaw['headers'],
            $payloadHasQueryParams ? $dto->queryParams : $existingRaw['queryParams'],
            $payloadHasBody ? $dto->body : $existingRaw['body'],
            null,
        );

        $apiRequest
            ->setFolder($folder)
            ->setName((string) $dto->name)
            ->setMethod((string) $dto->method)
            ->setUrl((string) $dto->url)
            ->setDescription($dto->description ?: null)
            ->setHeaders($preparedSecrets['headers'])
            ->setQueryParams($preparedSecrets['queryParams'])
            ->setBody($preparedSecrets['body'])
            ->setAuthMode($preparedAuth['authMode'])
            ->setAuthProfile($preparedAuth['authProfile'])
            ->setAuthOverrideEncrypted($preparedAuth['authOverrideEncrypted'])
            ->setAuthOverridePreview($preparedAuth['authOverridePreview'])
            ->setAuthConfig($preparedAuth['authConfig'])
            ->setEncryptedSecrets($preparedSecrets['encryptedSecrets'])
            ->setUpdatedBy($user);

        if ($before !== $versionManager->buildSnapshot($apiRequest)) {
            $versionManager->createVersion($apiRequest, $user);
        }

        $entityManager->flush();

        return $this->successResponse($this->serializeApiRequest($apiRequest));
    }

    #[Route('/api/requests/{id}', name: 'api_request_delete', methods: ['DELETE'])]
    public function delete(ApiRequest $apiRequest, EntityManagerInterface $entityManager): JsonResponse
    {
        $this->denyAccessUnlessGranted(ProjectVoter::MANAGE_CONTENT, $apiRequest->getCollection()->getProject());

        $entityManager->remove($apiRequest);
        $entityManager->flush();

        return $this->noContentResponse();
    }

    #[Route('/api/requests/{id}/versions', name: 'api_request_versions', methods: ['GET'])]
    public function versions(ApiRequest $apiRequest, ApiRequestVersionRepository $versionRepository): JsonResponse
    {
        $this->denyAccessUnlessGranted(ProjectVoter::VIEW, $apiRequest->getCollection()->getProject());

        $items = array_map([$this, 'serializeVersion'], $versionRepository->findByApiRequest($apiRequest));

        return $this->successResponse($items, meta: ['count' => \count($items)]);
    }

    #[Route('/api/requests/{requestId}/versions/{versionId}', name: 'api_request_version_show', methods: ['GET'])]
    public function showVersion(int $requestId, int $versionId, ApiRequestRepository $apiRequestRepository, ApiRequestVersionRepository $versionRepository): JsonResponse
    {
        $apiRequest = $apiRequestRepository->find($requestId);
        $version = $versionRepository->find($versionId);

        if (!$apiRequest instanceof ApiRequest || !$version instanceof ApiRequestVersion || $version->getApiRequest()->getId() !== $apiRequest->getId()) {
            return $this->notFound('Version not found.');
        }

        $this->denyAccessUnlessGranted(ProjectVoter::VIEW, $apiRequest->getCollection()->getProject());

        return $this->successResponse($this->serializeVersion($version));
    }

    #[Route('/api/requests/{id}/executions', name: 'api_request_execution_index', methods: ['GET'])]
    public function executions(ApiRequest $apiRequest, RequestExecutionRepository $executionRepository): JsonResponse
    {
        $this->denyAccessUnlessGranted(ProjectVoter::VIEW, $apiRequest->getCollection()->getProject());

        $items = array_map([$this, 'serializeExecution'], $executionRepository->findByApiRequest($apiRequest));

        return $this->successResponse($items, meta: ['count' => \count($items)]);
    }

    #[Route('/api/request-executions/{id}', name: 'api_request_execution_show', methods: ['GET'])]
    public function showExecution(RequestExecution $execution): JsonResponse
    {
        $this->denyAccessUnlessGranted(ProjectVoter::VIEW, $execution->getApiRequest()->getCollection()->getProject());

        return $this->successResponse($this->serializeExecution($execution));
    }

    #[Route('/api/requests/{id}/execute', name: 'api_request_execute', methods: ['POST'])]
    public function execute(
        ApiRequest $apiRequest,
        Request $request,
        #[CurrentUser] User $user,
        ValidatorInterface $validator,
        EnvironmentRepository $environmentRepository,
        ApiRequestExecutionService $executionService,
        EntityManagerInterface $entityManager,
    ): JsonResponse {
        $this->denyAccessUnlessGranted(ProjectVoter::VIEW, $apiRequest->getCollection()->getProject());

        try {
            $payload = $this->decodeRequest($request);
        } catch (\InvalidArgumentException $exception) {
            return $this->badRequest($exception->getMessage());
        }

        $dto = new ExecuteApiRequestRequest();
        $dto->environmentId = isset($payload['environmentId']) ? (int) $payload['environmentId'] : null;
        $violations = $validator->validate($dto);
        if (0 !== \count($violations)) {
            return $this->validationErrorResponse($violations);
        }

        $environment = null;
        if (null !== $dto->environmentId) {
            $environment = $environmentRepository->find($dto->environmentId);
            if (!$environment instanceof Environment || $environment->getWorkspace()->getId() !== $apiRequest->getCollection()->getProject()->getWorkspace()->getId()) {
                return $this->badRequest('Environment must belong to the same workspace.');
            }
        }

        $execution = $executionService->execute($apiRequest, $user, $environment);
        $entityManager->persist($execution);
        $entityManager->flush();

        $statusCode = match ($execution->getStatus()) {
            RequestExecution::STATUS_SUCCEEDED => Response::HTTP_OK,
            RequestExecution::STATUS_BLOCKED => Response::HTTP_BAD_REQUEST,
            default => Response::HTTP_BAD_GATEWAY,
        };

        return $this->successResponse($this->serializeExecution($execution), $statusCode);
    }

    private function hydrateApiRequestDto(array $payload, ?ApiRequest $apiRequest, ApiRequestInputNormalizer $inputNormalizer): ApiRequestUpsertRequest
    {
        $queryParamsPayload = $payload['queryParams'] ?? $payload['queryParameters'] ?? null;
        $authOverridePayload = $payload['authOverride'] ?? $payload['authConfig'] ?? $payload['auth'] ?? null;
        $payloadHasAuthOverride = array_key_exists('authOverride', $payload) || array_key_exists('authConfig', $payload) || array_key_exists('auth', $payload);

        $dto = new ApiRequestUpsertRequest();
        $dto->name = isset($payload['name']) ? trim((string) $payload['name']) : $apiRequest?->getName();
        $dto->method = isset($payload['method']) ? strtoupper((string) $payload['method']) : $apiRequest?->getMethod();
        $dto->url = isset($payload['url']) ? trim((string) $payload['url']) : $apiRequest?->getUrl();
        $dto->description = array_key_exists('description', $payload) ? trim((string) $payload['description']) : $apiRequest?->getDescription();
        $dto->headers = array_key_exists('headers', $payload)
            ? $inputNormalizer->normalizeKeyValueList($payload['headers'], 'headers')
            : ($apiRequest?->getHeaders() ?? []);
        $dto->queryParams = array_key_exists('queryParams', $payload) || array_key_exists('queryParameters', $payload)
            ? $inputNormalizer->normalizeKeyValueList($queryParamsPayload, 'queryParams')
            : ($apiRequest?->getQueryParams() ?? []);
        $dto->body = array_key_exists('body', $payload)
            ? $inputNormalizer->normalizeBody($payload['body'])
            : $apiRequest?->getBody();
        $dto->authOverride = $payloadHasAuthOverride
            ? $inputNormalizer->normalizeAuthConfig($authOverridePayload)
            : ($apiRequest?->getAuthOverridePreview() ?? $apiRequest?->getAuthConfig());
        $dto->authConfig = $dto->authOverride;
        $dto->authProfileId = array_key_exists('authProfileId', $payload)
            ? $inputNormalizer->normalizeNullablePositiveInt($payload['authProfileId'], 'authProfileId')
            : $apiRequest?->getAuthProfile()?->getId();
        if (array_key_exists('authMode', $payload)) {
            $dto->authMode = $inputNormalizer->normalizeAuthMode($payload['authMode']);
        } elseif (array_key_exists('authProfileId', $payload) && null !== $dto->authProfileId) {
            $dto->authMode = ApiRequest::AUTH_MODE_PROJECT_PROFILE;
        } elseif ($payloadHasAuthOverride) {
            $dto->authMode = null === $dto->authOverride ? ApiRequest::AUTH_MODE_NONE : ApiRequest::AUTH_MODE_INLINE;
        } else {
            $dto->authMode = $apiRequest?->getAuthMode() ?? ApiRequest::AUTH_MODE_NONE;
        }
        $dto->folderId = array_key_exists('folderId', $payload) ? (($payload['folderId'] === null) ? null : (int) $payload['folderId']) : $apiRequest?->getFolder()?->getId();

        return $dto;
    }

    private function resolveFolder(?int $folderId, CollectionEntity $collection, CollectionFolderRepository $folderRepository): CollectionFolder|JsonResponse|null
    {
        if (null === $folderId) {
            return null;
        }

        $folder = $folderRepository->find($folderId);
        if (!$folder instanceof CollectionFolder || $folder->getCollection()->getId() !== $collection->getId()) {
            return $this->badRequest('Folder must belong to the same collection.');
        }

        return $folder;
    }

    /**
     * @return array{
     *   authMode: string,
     *   authProfile: ProjectAuthProfile|null,
     *   authOverrideEncrypted: string|null,
     *   authOverridePreview: array<string, mixed>|null,
     *   authConfig: array<string, mixed>|null
     * }|JsonResponse
     */
    private function prepareAuthState(
        CollectionEntity $collection,
        array $payload,
        ApiRequestUpsertRequest $dto,
        ?ApiRequest $existing,
        ProjectAuthProfileRepository $authProfileRepository,
        AuthConfigurationManager $authConfigurationManager,
        ?AuthProfileResolver $authProfileResolver,
    ): array|JsonResponse {
        $payloadTouchesAuth = array_key_exists('authMode', $payload)
            || array_key_exists('authProfileId', $payload)
            || array_key_exists('authOverride', $payload)
            || array_key_exists('authConfig', $payload)
            || array_key_exists('auth', $payload);

        if (!$payloadTouchesAuth && $existing instanceof ApiRequest && $authProfileResolver instanceof AuthProfileResolver) {
            try {
                $resolved = $authProfileResolver->resolve($existing);
            } catch (\InvalidArgumentException $exception) {
                return $this->badRequest($exception->getMessage());
            }

            if (ApiRequest::AUTH_MODE_PROJECT_PROFILE === $resolved['mode']) {
                return [
                    'authMode' => ApiRequest::AUTH_MODE_PROJECT_PROFILE,
                    'authProfile' => $existing->getAuthProfile(),
                    'authOverrideEncrypted' => null,
                    'authOverridePreview' => null,
                    'authConfig' => null,
                ];
            }

            if (ApiRequest::AUTH_MODE_INLINE === $resolved['mode']) {
                $prepared = $authConfigurationManager->prepareForStorage($resolved['config']);

                return [
                    'authMode' => ApiRequest::AUTH_MODE_INLINE,
                    'authProfile' => null,
                    'authOverrideEncrypted' => $prepared['encrypted'],
                    'authOverridePreview' => $prepared['preview'],
                    'authConfig' => $prepared['preview'],
                ];
            }
        }

        $mode = $dto->authMode ?? ApiRequest::AUTH_MODE_NONE;
        if (ApiRequest::AUTH_MODE_PROJECT_PROFILE === $mode) {
            if (null === $dto->authProfileId) {
                return $this->badRequest('Field "authProfileId" is required when authMode is "project_profile".');
            }

            $profile = $authProfileRepository->find($dto->authProfileId);
            if (!$profile instanceof ProjectAuthProfile || $profile->getProject()->getId() !== $collection->getProject()->getId()) {
                return $this->badRequest('The selected auth profile must belong to the same project.');
            }

            return [
                'authMode' => ApiRequest::AUTH_MODE_PROJECT_PROFILE,
                'authProfile' => $profile,
                'authOverrideEncrypted' => null,
                'authOverridePreview' => null,
                'authConfig' => null,
            ];
        }

        if (ApiRequest::AUTH_MODE_INLINE === $mode) {
            $existingInlineConfig = null;
            if ($existing instanceof ApiRequest && $authProfileResolver instanceof AuthProfileResolver) {
                try {
                    $resolved = $authProfileResolver->resolve($existing);
                    if (ApiRequest::AUTH_MODE_INLINE === $resolved['mode']) {
                        $existingInlineConfig = $resolved['config'];
                    }
                } catch (\InvalidArgumentException) {
                    $existingInlineConfig = null;
                }
            }

            try {
                $config = $authConfigurationManager->completeConfig($dto->authOverride, $existingInlineConfig, 'authOverride');
            } catch (\InvalidArgumentException $exception) {
                return $this->badRequest($exception->getMessage());
            }

            if (null === $config) {
                return $this->badRequest('Field "authOverride" is required when authMode is "inline".');
            }

            $prepared = $authConfigurationManager->prepareForStorage($config);

            return [
                'authMode' => ApiRequest::AUTH_MODE_INLINE,
                'authProfile' => null,
                'authOverrideEncrypted' => $prepared['encrypted'],
                'authOverridePreview' => $prepared['preview'],
                'authConfig' => $prepared['preview'],
            ];
        }

        return [
            'authMode' => ApiRequest::AUTH_MODE_NONE,
            'authProfile' => null,
            'authOverrideEncrypted' => null,
            'authOverridePreview' => null,
            'authConfig' => null,
        ];
    }

    /** @return array<string, mixed> */
    private function serializeApiRequest(ApiRequest $apiRequest): array
    {
        $auth = $this->serializeAuthSelection($apiRequest);

        return [
            'id' => $apiRequest->getId(),
            'collectionId' => $apiRequest->getCollection()->getId(),
            'folderId' => $apiRequest->getFolder()?->getId(),
            'name' => $apiRequest->getName(),
            'method' => $apiRequest->getMethod(),
            'url' => $apiRequest->getUrl(),
            'description' => $apiRequest->getDescription(),
            'headers' => $apiRequest->getHeaders(),
            'queryParams' => $apiRequest->getQueryParams(),
            'body' => $apiRequest->getBody(),
            'authMode' => $auth['authMode'],
            'authProfileId' => $auth['authProfileId'],
            'authProfile' => $auth['authProfile'],
            'authOverridePreview' => $auth['authOverridePreview'],
            'authConfig' => $auth['authConfig'],
            'createdBy' => $apiRequest->getCreatedBy()->getId(),
            'updatedBy' => $apiRequest->getUpdatedBy()->getId(),
            'createdAt' => $apiRequest->getCreatedAt()->format(\DATE_ATOM),
            'updatedAt' => $apiRequest->getUpdatedAt()->format(\DATE_ATOM),
        ];
    }

    /** @return array<string, mixed> */
    private function serializeVersion(ApiRequestVersion $version): array
    {
        return [
            'id' => $version->getId(),
            'apiRequestId' => $version->getApiRequest()->getId(),
            'versionNumber' => $version->getVersionNumber(),
            'snapshot' => $version->getSnapshot(),
            'createdBy' => $version->getCreatedBy()->getId(),
            'createdAt' => $version->getCreatedAt()->format(\DATE_ATOM),
        ];
    }

    /** @return array<string, mixed> */
    private function serializeExecution(RequestExecution $execution): array
    {
        return [
            'id' => $execution->getId(),
            'apiRequestId' => $execution->getApiRequest()->getId(),
            'environmentId' => $execution->getEnvironment()?->getId(),
            'executedBy' => $execution->getExecutedBy()->getId(),
            'status' => $execution->getStatus(),
            'requestMethod' => $execution->getRequestMethod(),
            'requestUrl' => $execution->getRequestUrl(),
            'requestSnapshot' => $execution->getRequestSnapshot(),
            'responseStatusCode' => $execution->getResponseStatusCode(),
            'responseHeaders' => $execution->getResponseHeaders(),
            'responseBody' => $execution->getResponseBody(),
            'responseBodySize' => $execution->getResponseBodySize(),
            'durationMs' => $execution->getDurationMs(),
            'errorMessage' => $execution->getErrorMessage(),
            'metadata' => $execution->getMetadata(),
            'executedAt' => $execution->getExecutedAt()->format(\DATE_ATOM),
        ];
    }

    /** @return array<string, mixed> */
    private function serializeAuthSelection(ApiRequest $apiRequest): array
    {
        $mode = ApiRequest::AUTH_MODE_NONE;
        $authProfile = null;
        $authProfileId = null;
        $authOverridePreview = null;

        if ($apiRequest->getAuthProfile() instanceof ProjectAuthProfile) {
            $mode = ApiRequest::AUTH_MODE_PROJECT_PROFILE;
            $authProfileId = $apiRequest->getAuthProfile()?->getId();
            $authProfile = $this->serializeAuthProfileSummary($apiRequest->getAuthProfile());
        } elseif (null !== $apiRequest->getAuthOverridePreview() || null !== $apiRequest->getAuthOverrideEncrypted()) {
            $mode = ApiRequest::AUTH_MODE_INLINE;
            $authOverridePreview = $apiRequest->getAuthOverridePreview();
        } elseif (null !== $apiRequest->getAuthConfig()) {
            $mode = ApiRequest::AUTH_MODE_INLINE;
            $authOverridePreview = $apiRequest->getAuthConfig();
        }

        return [
            'authMode' => $mode,
            'authProfileId' => $authProfileId,
            'authProfile' => $authProfile,
            'authOverridePreview' => $authOverridePreview,
            'authConfig' => ApiRequest::AUTH_MODE_INLINE === $mode ? $authOverridePreview : null,
        ];
    }

    /** @return array<string, mixed> */
    private function serializeAuthProfileSummary(ProjectAuthProfile $profile): array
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
