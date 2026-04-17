<?php

namespace App\Tests\Controller\Api;

use App\Entity\ApiRequest;
use App\Entity\AuditLog;
use App\Entity\CollectionEntity;
use App\Entity\Environment;
use App\Entity\EnvironmentVariable;
use App\Entity\Project;
use App\Entity\ProjectAuthProfile;
use App\Entity\ProjectMember;
use App\Entity\RequestExecution;
use App\Entity\User;
use App\Entity\Workspace;
use App\Entity\WorkspaceMember;
use App\Repository\AuditLogRepository;
use App\Repository\RequestExecutionRepository;
use App\Service\ApiRequestExecutionService;
use App\Service\AuthConfigurationManager;
use App\Service\DnsResolver;
use App\Tests\Api\ApiWebTestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

class RequestExecutionApiTest extends ApiWebTestCase
{
    protected function tearDown(): void
    {
        DnsResolver::setResolverOverrideForTests(null);
        ApiRequestExecutionService::setHttpClientOverrideForTests(null);

        parent::tearDown();
    }

    public function testExecuteApiRequestPersistsHistoryAndAuditLogWithoutExposingSecrets(): void
    {
        [$owner, $project, $collection] = $this->createProjectContext();
        $capturedRequest = [];

        DnsResolver::setResolverOverrideForTests(static fn (string $host): array => match ($host) {
            'api.example.test' => ['93.184.216.34'],
            default => [],
        });
        ApiRequestExecutionService::setHttpClientOverrideForTests(new MockHttpClient([
            function (string $method, string $url, array $options) use (&$capturedRequest): MockResponse {
                $capturedRequest = [
                    'method' => $method,
                    'url' => $url,
                    'options' => $options,
                ];

                return new MockResponse('{"ok":true}', [
                    'http_code' => 200,
                    'response_headers' => [
                        'content-type: application/json',
                    ],
                ]);
            },
        ]));

        $client = $this->createAuthenticatedClient($owner);

        $client->jsonRequest('POST', sprintf('/api/workspaces/%d/environments', $project->getWorkspace()->getId()), [
            'name' => 'Dev',
        ]);
        self::assertSame(201, $client->getResponse()->getStatusCode());
        $environmentId = $this->responseData($client)['id'];

        $client->jsonRequest('POST', sprintf('/api/environments/%d/variables', $environmentId), [
            'keyName' => 'API_TOKEN',
            'value' => 'very-secret-token',
            'isSecret' => true,
        ]);
        self::assertSame(201, $client->getResponse()->getStatusCode());

        $client->jsonRequest('POST', sprintf('/api/environments/%d/variables', $environmentId), [
            'keyName' => 'PAGE',
            'value' => '2',
            'isSecret' => false,
        ]);
        self::assertSame(201, $client->getResponse()->getStatusCode());

        $client->jsonRequest('POST', sprintf('/api/collections/%d/requests', $collection->getId()), [
            'name' => 'List users',
            'method' => 'GET',
            'url' => 'https://api.example.test/users',
            'headers' => [
                ['key' => 'Authorization', 'value' => 'Bearer {{API_TOKEN}}'],
                ['key' => 'Accept', 'value' => 'application/json'],
            ],
            'queryParameters' => [
                ['key' => 'page', 'value' => '{{PAGE}}'],
            ],
        ]);
        self::assertSame(201, $client->getResponse()->getStatusCode());
        $requestPayload = $this->responseData($client);
        $requestId = $requestPayload['id'];

        $storedRequest = $this->entityManager->getRepository(ApiRequest::class)->find($requestId);
        self::assertInstanceOf(ApiRequest::class, $storedRequest);
        self::assertNull($storedRequest->getHeaders()[0]['value']);
        self::assertNotNull($storedRequest->getEncryptedSecrets());

        $storedVariable = $this->entityManager->getRepository(EnvironmentVariable::class)->findOneBy([
            'environment' => $environmentId,
            'keyName' => 'API_TOKEN',
        ]);
        self::assertInstanceOf(EnvironmentVariable::class, $storedVariable);
        self::assertNull($storedVariable->getValue());
        self::assertNotNull($storedVariable->getEncryptedValue());

        $client->jsonRequest('POST', sprintf('/api/requests/%d/execute', $requestId), [
            'environmentId' => $environmentId,
        ]);

        self::assertSame(200, $client->getResponse()->getStatusCode());
        $executionPayload = $this->responseData($client);
        self::assertSame(RequestExecution::STATUS_SUCCEEDED, $executionPayload['status']);
        self::assertSame('{"ok":true}', $executionPayload['responseBody']);
        self::assertNull($executionPayload['requestSnapshot']['headers'][0]['value']);

        $client->request('GET', sprintf('/api/requests/%d/executions', $requestId));
        self::assertSame(200, $client->getResponse()->getStatusCode());
        $historyPayload = $this->responseData($client);
        self::assertCount(1, $historyPayload);

        $client->request('GET', sprintf('/api/request-executions/%d', $executionPayload['id']));
        self::assertSame(200, $client->getResponse()->getStatusCode());

        $executions = static::getContainer()->get(RequestExecutionRepository::class)->findByApiRequest($storedRequest);
        self::assertCount(1, $executions);
        self::assertSame(200, $executions[0]->getResponseStatusCode());

        $logs = static::getContainer()->get(AuditLogRepository::class)->findAll();
        self::assertCount(1, $logs);
        self::assertSame('api_request.execute', $logs[0]->getAction());
        self::assertStringNotContainsString('very-secret-token', json_encode($logs[0]->getMetadata(), \JSON_THROW_ON_ERROR));
        self::assertSame('GET', $capturedRequest['method']);
        self::assertStringStartsWith('https://api.example.test/users', $capturedRequest['url']);
        self::assertStringContainsString('page=2', $capturedRequest['url']);
        self::assertEquals(5, $capturedRequest['options']['timeout']);
        self::assertStringContainsString('very-secret-token', strtolower(json_encode($capturedRequest['options']['normalized_headers'], \JSON_THROW_ON_ERROR)));
    }

    public function testExecuteBlocksSsrfTargetsAndPersistsBlockedExecution(): void
    {
        [$owner, , $collection] = $this->createProjectContext('owner-ssrf@test.local');
        $client = $this->createAuthenticatedClient($owner);

        $client->jsonRequest('POST', sprintf('/api/collections/%d/requests', $collection->getId()), [
            'name' => 'Blocked request',
            'method' => 'GET',
            'url' => 'http://127.0.0.1/internal',
        ]);
        self::assertResponseStatusCodeSame(201);
        $requestId = $this->responseData($client)['id'];

        $client->jsonRequest('POST', sprintf('/api/requests/%d/execute', $requestId), []);

        self::assertResponseStatusCodeSame(400);
        $payload = $this->responseData($client);
        self::assertSame(RequestExecution::STATUS_BLOCKED, $payload['status']);
        self::assertStringContainsString('blocked', strtolower((string) $payload['errorMessage']));

        $execution = $this->entityManager->getRepository(RequestExecution::class)->find($payload['id']);
        self::assertInstanceOf(RequestExecution::class, $execution);
        self::assertSame(RequestExecution::STATUS_BLOCKED, $execution->getStatus());

        $logs = $this->entityManager->getRepository(AuditLog::class)->findAll();
        self::assertCount(1, $logs);
    }

    public function testExecuteFailsWhenResponseExceedsConfiguredLimit(): void
    {
        [$owner, , $collection] = $this->createProjectContext('owner-size@test.local');

        DnsResolver::setResolverOverrideForTests(static fn (string $host): array => ['93.184.216.34']);
        ApiRequestExecutionService::setHttpClientOverrideForTests(new MockHttpClient([
            new MockResponse(str_repeat('A', 9000), [
                'http_code' => 200,
                'response_headers' => [
                    'content-type: text/plain',
                ],
            ]),
        ]));

        $client = $this->createAuthenticatedClient($owner);

        $client->jsonRequest('POST', sprintf('/api/collections/%d/requests', $collection->getId()), [
            'name' => 'Big response',
            'method' => 'GET',
            'url' => 'https://api.example.test/large',
        ]);
        self::assertSame(201, $client->getResponse()->getStatusCode());
        $requestId = $this->responseData($client)['id'];

        $client->jsonRequest('POST', sprintf('/api/requests/%d/execute', $requestId), []);

        self::assertSame(502, $client->getResponse()->getStatusCode());
        $payload = $this->responseData($client);
        self::assertSame(RequestExecution::STATUS_FAILED, $payload['status']);
        self::assertStringContainsString('maximum size', strtolower((string) $payload['errorMessage']));
    }

    public function testExecuteApiRequestWithProjectBearerProfile(): void
    {
        [$owner, $project, $collection] = $this->createProjectContext('owner-bearer@test.local');
        $capturedRequest = [];

        DnsResolver::setResolverOverrideForTests(static fn (string $host): array => ['93.184.216.34']);
        ApiRequestExecutionService::setHttpClientOverrideForTests(new MockHttpClient([
            function (string $method, string $url, array $options) use (&$capturedRequest): MockResponse {
                $capturedRequest = compact('method', 'url', 'options');

                return new MockResponse('ok', ['http_code' => 200]);
            },
        ]));

        $client = $this->createAuthenticatedClient($owner);
        $profile = $this->createAuthProfile($project, $owner, [
            'type' => 'bearer',
            'token' => 'secret-bearer-token',
        ], 'Bearer prod');

        $client->jsonRequest('POST', sprintf('/api/collections/%d/requests', $collection->getId()), [
            'name' => 'Bearer request',
            'method' => 'GET',
            'url' => 'https://api.example.test/secure',
            'authMode' => 'project_profile',
            'authProfileId' => $profile->getId(),
        ]);
        self::assertResponseStatusCodeSame(201);
        self::assertNull($this->responseData($client)['authConfig']);
        $requestId = $this->responseData($client)['id'];

        $client->jsonRequest('POST', sprintf('/api/requests/%d/execute', $requestId), []);
        self::assertResponseStatusCodeSame(200);
        $payload = $this->responseData($client);
        self::assertSame('project_profile', $payload['requestSnapshot']['auth']['mode']);
        self::assertSame($profile->getId(), $payload['requestSnapshot']['auth']['profileId']);
        self::assertNull($payload['requestSnapshot']['auth']['preview']['token']);
        self::assertStringContainsString('secret-bearer-token', json_encode($capturedRequest['options']['normalized_headers'], \JSON_THROW_ON_ERROR));
    }

    public function testExecuteApiRequestWithProjectBasicProfile(): void
    {
        [$owner, $project, $collection] = $this->createProjectContext('owner-basic@test.local');
        $capturedRequest = [];

        DnsResolver::setResolverOverrideForTests(static fn (string $host): array => ['93.184.216.34']);
        ApiRequestExecutionService::setHttpClientOverrideForTests(new MockHttpClient([
            function (string $method, string $url, array $options) use (&$capturedRequest): MockResponse {
                $capturedRequest = compact('method', 'url', 'options');

                return new MockResponse('ok', ['http_code' => 200]);
            },
        ]));

        $client = $this->createAuthenticatedClient($owner);
        $profile = $this->createAuthProfile($project, $owner, [
            'type' => 'basic',
            'username' => 'john',
            'password' => 'secret-password',
        ], 'Basic prod');

        $client->jsonRequest('POST', sprintf('/api/collections/%d/requests', $collection->getId()), [
            'name' => 'Basic request',
            'method' => 'GET',
            'url' => 'https://api.example.test/secure-basic',
            'authMode' => 'project_profile',
            'authProfileId' => $profile->getId(),
        ]);
        self::assertResponseStatusCodeSame(201);
        $requestId = $this->responseData($client)['id'];

        $client->jsonRequest('POST', sprintf('/api/requests/%d/execute', $requestId), []);
        self::assertResponseStatusCodeSame(200);

        $headersJson = json_encode($capturedRequest['options']['normalized_headers'], \JSON_THROW_ON_ERROR);
        self::assertStringContainsString(base64_encode('john:secret-password'), $headersJson);
    }

    /**
     * @return array{0: User, 1: Project, 2: CollectionEntity}
     */
    private function createProjectContext(string $email = 'owner-exec@test.local'): array
    {
        $owner = $this->createUser($email);

        $workspace = (new Workspace())
            ->setName('Execution workspace')
            ->setOwner($owner);

        $project = (new Project())
            ->setWorkspace($workspace)
            ->setName('Execution project')
            ->setCreatedBy($owner);

        $collection = (new CollectionEntity())
            ->setProject($project)
            ->setName('Execution collection');

        $this->entityManager->persist($workspace);
        $this->entityManager->persist($project);
        $this->entityManager->persist($collection);
        $this->entityManager->persist(
            (new WorkspaceMember())->setWorkspace($workspace)->setUser($owner)->setRole(WorkspaceMember::ROLE_OWNER)
        );
        $this->entityManager->persist(
            (new ProjectMember())->setProject($project)->setUser($owner)->setRole(ProjectMember::ROLE_MANAGER)
        );
        $this->entityManager->flush();

        return [$owner, $project, $collection];
    }

    /**
     * @param array<string, mixed> $config
     */
    private function createAuthProfile(Project $project, User $user, array $config, string $name): ProjectAuthProfile
    {
        /** @var AuthConfigurationManager $authConfigurationManager */
        $authConfigurationManager = static::getContainer()->get(AuthConfigurationManager::class);
        $prepared = $authConfigurationManager->prepareForStorage($config);

        $profile = (new ProjectAuthProfile())
            ->setProject($project)
            ->setName($name)
            ->setType((string) $config['type'])
            ->setConfigEncrypted((string) $prepared['encrypted'])
            ->setConfigPreview($prepared['preview'])
            ->setCreatedBy($user)
            ->setUpdatedBy($user);

        $this->entityManager->persist($profile);
        $this->entityManager->flush();

        return $profile;
    }
}
