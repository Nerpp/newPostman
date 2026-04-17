<?php

namespace App\Service;

use App\Entity\ApiRequest;
use App\Entity\Environment;
use App\Entity\RequestExecution;
use App\Entity\User;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class ApiRequestExecutionService
{
    private static ?HttpClientInterface $httpClientOverride = null;

    public static function setHttpClientOverrideForTests(?HttpClientInterface $httpClient): void
    {
        self::$httpClientOverride = $httpClient;
    }

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly SsrfGuard $ssrfGuard,
        private readonly ApiRequestSecretManager $apiRequestSecretManager,
        private readonly AuthProfileResolver $authProfileResolver,
        private readonly HttpAuthApplier $httpAuthApplier,
        private readonly ApiRequestVariableResolver $variableResolver,
        private readonly AuditLogger $auditLogger,
        private readonly int $timeoutSeconds,
        private readonly int $maxResponseBytes,
    ) {
    }

    public function execute(ApiRequest $apiRequest, User $user, ?Environment $environment = null): RequestExecution
    {
        $httpClient = self::$httpClientOverride ?? $this->httpClient;
        $raw = $this->apiRequestSecretManager->reveal($apiRequest);
        $resolvedAuth = [
            'mode' => ApiRequest::AUTH_MODE_NONE,
            'type' => 'none',
            'config' => null,
            'preview' => null,
            'profileId' => null,
            'profileName' => null,
        ];
        $resolvedUrl = (string) $this->variableResolver->resolveMixed($apiRequest->getUrl(), $environment);
        $guardResult = null;

        $execution = (new RequestExecution())
            ->setApiRequest($apiRequest)
            ->setEnvironment($environment)
            ->setExecutedBy($user)
            ->setRequestMethod($apiRequest->getMethod())
            ->setRequestUrl($resolvedUrl)
            ->setRequestSnapshot($this->buildRequestSnapshot($apiRequest, $resolvedUrl, $environment, $resolvedAuth));

        $startedAt = microtime(true);

        try {
            $resolvedAuth = $this->authProfileResolver->resolve($apiRequest);
            $execution->setRequestSnapshot($this->buildRequestSnapshot($apiRequest, $resolvedUrl, $environment, $resolvedAuth));
            $resolvedHeaders = $this->buildHeaders($raw['headers'], $environment);
            $resolvedQuery = $this->buildQuery($raw['queryParams'], $environment);
            $requestTransport = $this->httpAuthApplier->apply($resolvedHeaders, $resolvedQuery, $resolvedAuth['config'], $environment);
            $guardResult = $this->ssrfGuard->assertUrlAllowed($resolvedUrl);

            $response = $httpClient->request($apiRequest->getMethod(), $resolvedUrl, [
                'headers' => $requestTransport['headers'],
                'query' => $requestTransport['query'],
                'body' => $this->buildBody($raw['body'], $environment),
                'timeout' => $this->timeoutSeconds,
                'max_redirects' => 0,
            ]);

            $body = '';
            foreach ($httpClient->stream($response) as $chunk) {
                if ($chunk->isFirst()) {
                    continue;
                }

                if ($chunk->isLast()) {
                    continue;
                }

                $body .= $chunk->getContent();
                if (strlen($body) > $this->maxResponseBytes) {
                    $response->cancel();
                    throw new \RuntimeException(sprintf('Response exceeded maximum size of %d bytes.', $this->maxResponseBytes));
                }
            }

            $execution
                ->setStatus(RequestExecution::STATUS_SUCCEEDED)
                ->setResponseStatusCode($response->getStatusCode())
                ->setResponseHeaders($response->getHeaders(false))
                ->setResponseBody($body)
                ->setResponseBodySize(strlen($body))
                ->setDurationMs((int) round((microtime(true) - $startedAt) * 1000))
                ->setMetadata([
                    'authMode' => $resolvedAuth['mode'],
                    'authType' => $resolvedAuth['type'],
                    'resolvedIps' => $guardResult['ips'],
                    'timeoutSeconds' => $this->timeoutSeconds,
                    'maxResponseBytes' => $this->maxResponseBytes,
                ]);

            $this->auditLogger->log($user, 'api_request.execute', 'ApiRequest', $apiRequest->getId(), [
                'status' => $execution->getStatus(),
                'responseStatusCode' => $execution->getResponseStatusCode(),
                'environmentId' => $environment?->getId(),
            ]);
        } catch (\Throwable $exception) {
            $execution
                ->setStatus($exception instanceof \InvalidArgumentException ? RequestExecution::STATUS_BLOCKED : RequestExecution::STATUS_FAILED)
                ->setErrorMessage($exception->getMessage())
                ->setDurationMs((int) round((microtime(true) - $startedAt) * 1000))
                ->setMetadata([
                    'authMode' => $resolvedAuth['mode'] ?? ApiRequest::AUTH_MODE_NONE,
                    'authType' => $resolvedAuth['type'] ?? 'none',
                    'resolvedIps' => $guardResult['ips'] ?? [],
                    'timeoutSeconds' => $this->timeoutSeconds,
                    'maxResponseBytes' => $this->maxResponseBytes,
                ]);

            $this->auditLogger->log($user, 'api_request.execute', 'ApiRequest', $apiRequest->getId(), [
                'status' => $execution->getStatus(),
                'error' => $execution->getErrorMessage(),
                'environmentId' => $environment?->getId(),
            ]);
        }

        return $execution;
    }

    /**
     * @param array<string, mixed> $resolvedAuth
     * @return array<string, mixed>
     */
    private function buildRequestSnapshot(ApiRequest $apiRequest, string $resolvedUrl, ?Environment $environment, array $resolvedAuth): array
    {
        return [
            'name' => $apiRequest->getName(),
            'method' => $apiRequest->getMethod(),
            'url' => $resolvedUrl,
            'headers' => $apiRequest->getHeaders(),
            'queryParams' => $apiRequest->getQueryParams(),
            'body' => $apiRequest->getBody(),
            'auth' => [
                'mode' => $resolvedAuth['mode'] ?? ApiRequest::AUTH_MODE_NONE,
                'type' => $resolvedAuth['type'] ?? 'none',
                'profileId' => $resolvedAuth['profileId'] ?? null,
                'profileName' => $resolvedAuth['profileName'] ?? null,
                'preview' => $resolvedAuth['preview'] ?? null,
            ],
            'environmentId' => $environment?->getId(),
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $headers
     * @return array<string, string>
     */
    private function buildHeaders(array $headers, ?Environment $environment): array
    {
        $resolvedHeaders = [];
        foreach ($this->variableResolver->resolveMixed($headers, $environment) as $header) {
            if (!\is_array($header) || !isset($header['key'])) {
                continue;
            }

            if (isset($header['enabled']) && false === (bool) $header['enabled']) {
                continue;
            }

            $key = trim((string) $header['key']);
            if ('' === $key) {
                continue;
            }

            $resolvedHeaders[$key] = (string) ($header['value'] ?? '');
        }

        return $resolvedHeaders;
    }

    /**
     * @param array<int, array<string, mixed>> $queryParams
     * @return array<string, string>
     */
    private function buildQuery(array $queryParams, ?Environment $environment): array
    {
        $resolved = [];
        foreach ($this->variableResolver->resolveMixed($queryParams, $environment) as $parameter) {
            if (!\is_array($parameter) || !isset($parameter['key'])) {
                continue;
            }

            if (isset($parameter['enabled']) && false === (bool) $parameter['enabled']) {
                continue;
            }

            $key = trim((string) $parameter['key']);
            if ('' === $key) {
                continue;
            }

            $resolved[$key] = (string) ($parameter['value'] ?? '');
        }

        return $resolved;
    }

    /**
     * @param array<string, mixed>|null $body
     * @return array<string, mixed>|string|null
     */
    private function buildBody(?array $body, ?Environment $environment): array|string|null
    {
        if (null === $body) {
            return null;
        }

        $resolvedBody = $this->variableResolver->resolveMixed($body, $environment);
        if (!\is_array($resolvedBody)) {
            return null;
        }

        $mode = strtolower((string) ($resolvedBody['mode'] ?? ''));
        if ('json' === $mode) {
            return json_encode($resolvedBody['content'] ?? [], \JSON_THROW_ON_ERROR);
        }

        if ('raw' === $mode) {
            return isset($resolvedBody['content']) ? (string) $resolvedBody['content'] : null;
        }

        return json_encode($resolvedBody, \JSON_THROW_ON_ERROR);
    }
}
