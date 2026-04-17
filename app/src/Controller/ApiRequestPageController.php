<?php

namespace App\Controller;

use App\Entity\ApiRequest;
use App\Entity\ProjectAuthProfile;
use App\Entity\RequestExecution;
use App\Entity\User;
use App\Repository\ProjectAuthProfileRepository;
use App\Security\Voter\ProjectVoter;
use App\Service\ApiRequestExecutionService;
use App\Service\ApiRequestSecretManager;
use App\Service\ApiRequestVersionManager;
use App\Service\AuthConfigurationManager;
use App\Service\AuthProfileResolver;
use App\Service\WebApiRequestFormMapper;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final class ApiRequestPageController extends AbstractController
{
    #[Route('/requests/{id}', name: 'app_api_request_show', methods: ['GET', 'POST'])]
    public function show(
        ApiRequest $apiRequest,
        Request $request,
        #[CurrentUser] User $user,
        ProjectAuthProfileRepository $authProfileRepository,
        WebApiRequestFormMapper $formMapper,
        ApiRequestSecretManager $secretManager,
        AuthConfigurationManager $authConfigurationManager,
        AuthProfileResolver $authProfileResolver,
        ApiRequestVersionManager $versionManager,
        ApiRequestExecutionService $executionService,
        EntityManagerInterface $entityManager,
    ): Response {
        $this->denyAccessUnlessGranted(ProjectVoter::VIEW, $apiRequest->getCollection()->getProject());

        if ($request->isMethod('POST')) {
            $response = $this->handleSubmit(
                $apiRequest,
                $request,
                $user,
                $authProfileRepository,
                $formMapper,
                $secretManager,
                $authProfileResolver,
                $authConfigurationManager,
                $versionManager,
                $executionService,
                $entityManager,
            );
            if ($response instanceof RedirectResponse) {
                return $response;
            }
        }

        $raw = $secretManager->reveal($apiRequest);
        $authProfiles = $authProfileRepository->findByProject($apiRequest->getCollection()->getProject());
        $resolvedAuth = null;
        try {
            $resolvedAuth = $authProfileResolver->resolve($apiRequest);
        } catch (\InvalidArgumentException) {
            $resolvedAuth = null;
        }
        $latestExecutionPayloads = $request->getSession()->getFlashBag()->get('request_execution_payload');
        $latestExecution = null;
        if ([] !== $latestExecutionPayloads) {
            $decoded = json_decode((string) $latestExecutionPayloads[0], true);
            if (\is_array($decoded)) {
                $latestExecution = $decoded;
            }
        }
        $inlinePreview = ('inline' === ($resolvedAuth['mode'] ?? 'none'))
            ? ($resolvedAuth['preview'] ?? null)
            : null;

        return $this->render('request/show.html.twig', [
            'apiRequest' => $apiRequest,
            'authProfiles' => $authProfiles,
            'latestExecution' => $latestExecution,
            'latestExecutionInsight' => \is_array($latestExecution) ? $this->buildExecutionInsight($latestExecution) : null,
            'form' => [
                'name' => $apiRequest->getName(),
                'method' => $apiRequest->getMethod(),
                'url' => $apiRequest->getUrl(),
                'description' => $apiRequest->getDescription(),
                'headers_text' => $formMapper->headersToText($raw['headers']),
                'query_params_text' => $formMapper->queryParamsToText($raw['queryParams']),
                'body_mode' => $apiRequest->getBody()['mode'] ?? 'raw',
                'body_content' => $this->bodyToText($apiRequest->getBody()),
                'auth_mode' => $resolvedAuth['mode'] ?? ApiRequest::AUTH_MODE_NONE,
                'auth_profile_id' => $apiRequest->getAuthProfile()?->getId(),
                'auth_inline_type' => $inlinePreview['type'] ?? 'bearer',
                'auth_token' => '',
                'auth_username' => $inlinePreview['username'] ?? '',
                'auth_password' => '',
                'auth_api_key_placement' => $inlinePreview['placement'] ?? 'header',
                'auth_api_key_name' => $inlinePreview['name'] ?? 'X-API-Key',
                'auth_api_key_value' => '',
            ],
        ]);
    }

    private function handleSubmit(
        ApiRequest $apiRequest,
        Request $request,
        User $user,
        ProjectAuthProfileRepository $authProfileRepository,
        WebApiRequestFormMapper $formMapper,
        ApiRequestSecretManager $secretManager,
        AuthProfileResolver $authProfileResolver,
        AuthConfigurationManager $authConfigurationManager,
        ApiRequestVersionManager $versionManager,
        ApiRequestExecutionService $executionService,
        EntityManagerInterface $entityManager,
    ): RedirectResponse {
        $intent = (string) $request->request->get('intent', '');

        if ('update_request' === $intent) {
            $this->denyAccessUnlessGranted(ProjectVoter::MANAGE_CONTENT, $apiRequest->getCollection()->getProject());
            if (!$this->isCsrfTokenValid('api_request_action', (string) $request->request->get('_token', ''))) {
                $this->addFlash('request_error', 'La session de formulaire a expire. Recharge la page puis reessaie.');

                return $this->redirectToRoute('app_api_request_show', ['id' => $apiRequest->getId()]);
            }

            try {
                $mapped = $formMapper->map($request->request->all());
            } catch (\InvalidArgumentException $exception) {
                $this->addFlash('request_error', $exception->getMessage());

                return $this->redirectToRoute('app_api_request_show', ['id' => $apiRequest->getId()]);
            }

            if ('' === $mapped['name'] || '' === $mapped['url']) {
                $this->addFlash('request_error', 'Le nom de la requete et l\'URL sont obligatoires.');

                return $this->redirectToRoute('app_api_request_show', ['id' => $apiRequest->getId()]);
            }

            $before = $versionManager->buildSnapshot($apiRequest);
            $preparedAuth = $this->prepareAuthState(
                $apiRequest,
                $mapped,
                $authProfileRepository,
                $authProfileResolver,
                $authConfigurationManager,
            );
            if ($preparedAuth instanceof RedirectResponse) {
                return $preparedAuth;
            }

            $preparedSecrets = $secretManager->prepareForPersistence(
                $mapped['headers'],
                $mapped['queryParams'],
                $mapped['body'],
                null,
            );

            $apiRequest
                ->setName($mapped['name'])
                ->setMethod($mapped['method'])
                ->setUrl($mapped['url'])
                ->setDescription($mapped['description'])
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
            $this->addFlash('request_success', 'La requete a ete mise a jour.');

            return $this->redirectToRoute('app_api_request_show', ['id' => $apiRequest->getId()]);
        }

        if ('execute_request' === $intent) {
            $this->denyAccessUnlessGranted(ProjectVoter::VIEW, $apiRequest->getCollection()->getProject());
            if (!$this->isCsrfTokenValid('api_request_action', (string) $request->request->get('_token', ''))) {
                $this->addFlash('request_error', 'La session de formulaire a expire. Recharge la page puis reessaie.');

                return $this->redirectToRoute('app_api_request_show', ['id' => $apiRequest->getId()]);
            }

            $execution = $executionService->execute($apiRequest, $user);
            $entityManager->flush();

            $message = match ($execution->getStatus()) {
                RequestExecution::STATUS_SUCCEEDED => sprintf('Requete envoyee. Statut HTTP %d.', $execution->getResponseStatusCode() ?? 0),
                RequestExecution::STATUS_BLOCKED => 'Requete bloquee par les protections SSRF.',
                default => 'La requete a echoue.',
            };

            $this->addFlash('request_execution_payload', json_encode($this->serializeExecution($execution), \JSON_THROW_ON_ERROR));

            $this->addFlash(
                RequestExecution::STATUS_SUCCEEDED === $execution->getStatus() ? 'request_success' : 'request_error',
                $message,
            );

            return $this->redirectToRoute('app_api_request_show', ['id' => $apiRequest->getId()]);
        }

        $this->addFlash('request_error', 'Action de requete non prise en charge.');

        return $this->redirectToRoute('app_api_request_show', ['id' => $apiRequest->getId()]);
    }

    private function bodyToText(?array $body): string
    {
        if (null === $body) {
            return '';
        }

        $mode = strtolower((string) ($body['mode'] ?? 'raw'));
        $content = $body['content'] ?? '';

        if ('json' === $mode) {
            return json_encode($content, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE) ?: '';
        }

        return (string) $content;
    }

    /**
     * @param RequestExecution|array<string, mixed> $execution
     * @return array{
     *   executionLabel: string,
     *   executionTone: string,
     *   httpTone: string,
     *   hasBusinessError: bool,
     *   businessErrorTitle: ?string,
     *   businessErrorMessage: ?string
     * }
     */
    private function buildExecutionInsight(RequestExecution|array $execution): array
    {
        $status = $execution instanceof RequestExecution ? $execution->getStatus() : (string) ($execution['status'] ?? RequestExecution::STATUS_FAILED);
        $httpStatus = $execution instanceof RequestExecution ? $execution->getResponseStatusCode() : (($execution['responseStatusCode'] ?? null) !== null ? (int) $execution['responseStatusCode'] : null);
        $responseBody = $execution instanceof RequestExecution ? $execution->getResponseBody() : (($execution['responseBody'] ?? null) !== null ? (string) $execution['responseBody'] : null);

        $executionTone = match ($status) {
            RequestExecution::STATUS_SUCCEEDED => 'success',
            RequestExecution::STATUS_BLOCKED => 'warning',
            default => 'danger',
        };

        $executionLabel = match ($status) {
            RequestExecution::STATUS_SUCCEEDED => 'Execution OK',
            RequestExecution::STATUS_BLOCKED => 'Execution bloquee',
            default => 'Execution en erreur',
        };

        $httpTone = null !== $httpStatus && $httpStatus >= 400
            ? 'danger'
            : (null !== $httpStatus && $httpStatus >= 300 ? 'warning' : 'success');

        $businessError = $this->extractBusinessError($responseBody);

        return [
            'executionLabel' => $executionLabel,
            'executionTone' => $executionTone,
            'httpTone' => $httpTone,
            'hasBusinessError' => null !== $businessError,
            'businessErrorTitle' => null !== $businessError ? 'Erreur metier renvoyee par l\'API' : null,
            'businessErrorMessage' => $businessError,
        ];
    }

    /** @return array<string, mixed> */
    private function serializeExecution(RequestExecution $execution): array
    {
        return [
            'status' => $execution->getStatus(),
            'responseStatusCode' => $execution->getResponseStatusCode(),
            'responseHeaders' => $execution->getResponseHeaders(),
            'responseBody' => $execution->getResponseBody(),
            'durationMs' => $execution->getDurationMs(),
            'errorMessage' => $execution->getErrorMessage(),
            'executedAt' => (new \DateTimeImmutable())->format(\DATE_ATOM),
        ];
    }

    private function extractBusinessError(?string $responseBody): ?string
    {
        if (null === $responseBody || '' === trim($responseBody)) {
            return null;
        }

        try {
            $decoded = json_decode($responseBody, true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }

        if (!\is_array($decoded)) {
            return null;
        }

        if (isset($decoded['error']) && \is_string($decoded['error']) && '' !== trim($decoded['error'])) {
            return trim($decoded['error']);
        }

        if (isset($decoded['message']) && \is_string($decoded['message']) && '' !== trim($decoded['message'])) {
            return trim($decoded['message']);
        }

        if (isset($decoded['errors']) && \is_array($decoded['errors']) && [] !== $decoded['errors']) {
            return 'L\'API a retourne une liste d\'erreurs dans le body de reponse.';
        }

        return null;
    }

    /**
     * @param array<string, mixed> $mapped
     * @return array{
     *   authMode: string,
     *   authProfile: ProjectAuthProfile|null,
     *   authOverrideEncrypted: string|null,
     *   authOverridePreview: array<string, mixed>|null,
     *   authConfig: array<string, mixed>|null
     * }|RedirectResponse
     */
    private function prepareAuthState(
        ApiRequest $apiRequest,
        array $mapped,
        ProjectAuthProfileRepository $authProfileRepository,
        AuthProfileResolver $authProfileResolver,
        AuthConfigurationManager $authConfigurationManager,
    ): array|RedirectResponse {
        if (ApiRequest::AUTH_MODE_PROJECT_PROFILE === $mapped['authMode']) {
            $profileId = $mapped['authProfileId'] ?? null;
            $profile = null !== $profileId ? $authProfileRepository->find($profileId) : null;
            if (!$profile instanceof ProjectAuthProfile || $profile->getProject()->getId() !== $apiRequest->getCollection()->getProject()->getId()) {
                $this->addFlash('request_error', 'Le profil d\'authentification doit appartenir au meme projet.');

                return $this->redirectToRoute('app_api_request_show', ['id' => $apiRequest->getId()]);
            }

            return [
                'authMode' => ApiRequest::AUTH_MODE_PROJECT_PROFILE,
                'authProfile' => $profile,
                'authOverrideEncrypted' => null,
                'authOverridePreview' => null,
                'authConfig' => null,
            ];
        }

        if (ApiRequest::AUTH_MODE_INLINE === $mapped['authMode']) {
            $existingInlineConfig = null;
            try {
                $resolved = $authProfileResolver->resolve($apiRequest);
                if (ApiRequest::AUTH_MODE_INLINE === $resolved['mode']) {
                    $existingInlineConfig = $resolved['config'];
                }
            } catch (\InvalidArgumentException) {
                $existingInlineConfig = null;
            }

            try {
                $config = $authConfigurationManager->completeConfig($mapped['authOverride'], $existingInlineConfig, 'authOverride');
            } catch (\InvalidArgumentException $exception) {
                $this->addFlash('request_error', $exception->getMessage());

                return $this->redirectToRoute('app_api_request_show', ['id' => $apiRequest->getId()]);
            }

            if (null === $config) {
                $this->addFlash('request_error', 'L\'authentification specifique a la requete est incomplete.');

                return $this->redirectToRoute('app_api_request_show', ['id' => $apiRequest->getId()]);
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
}
