<?php

namespace App\Tests\Controller;

use App\Entity\CollectionEntity;
use App\Entity\Project;
use App\Entity\ProjectMember;
use App\Entity\User;
use App\Entity\Workspace;
use App\Entity\WorkspaceMember;
use App\Service\ApiRequestExecutionService;
use App\Service\DnsResolver;
use App\Tests\Api\ApiWebTestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

class RequestBuilderFlowTest extends ApiWebTestCase
{
    protected function tearDown(): void
    {
        DnsResolver::setResolverOverrideForTests(null);
        ApiRequestExecutionService::setHttpClientOverrideForTests(null);

        parent::tearDown();
    }

    public function testUserCanCreateAndExecuteRequestFromWebFlow(): void
    {
        [$user, $collection] = $this->createProjectContext();

        DnsResolver::setResolverOverrideForTests(static fn (string $host): array => ['93.184.216.34']);
        ApiRequestExecutionService::setHttpClientOverrideForTests(new MockHttpClient([
            new MockResponse('{"ok":true}', [
                'http_code' => 200,
                'response_headers' => [
                    'content-type: application/json',
                ],
            ]),
        ]));

        $client = $this->createAuthenticatedClient($user);

        $client->request('GET', '/collections/'.$collection->getId());
        self::assertResponseIsSuccessful();

        $client->submitForm('Creer la requete', [
            'name' => 'Create user',
            'method' => 'POST',
            'url' => 'https://api.example.test/users',
            'headers_text' => 'Content-Type: application/json',
            'query_params_text' => 'page=1',
            'body_mode' => 'json',
            'body_content' => '{"email":"john@example.test"}',
        ]);

        self::assertResponseRedirects();
        $client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Create user', $client->getResponse()->getContent());
        self::assertStringContainsString('https://api.example.test/users', $client->getResponse()->getContent());

        $client->submitForm('Envoyer');

        self::assertResponseRedirects();
        $client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('HTTP 200', $client->getResponse()->getContent());
        self::assertStringContainsString('{"ok":true}', html_entity_decode($client->getResponse()->getContent()));
    }

    public function testExecutionUiHighlightsBusinessErrorEvenWhenHttpStatusIs200(): void
    {
        [$user, $collection] = $this->createProjectContext();

        DnsResolver::setResolverOverrideForTests(static fn (string $host): array => ['93.184.216.34']);
        ApiRequestExecutionService::setHttpClientOverrideForTests(new MockHttpClient([
            new MockResponse('{"error":"Vous devez etre connecte"}', [
                'http_code' => 200,
                'response_headers' => [
                    'content-type: application/json',
                ],
            ]),
        ]));

        $client = $this->createAuthenticatedClient($user);

        $client->request('GET', '/collections/'.$collection->getId());
        self::assertResponseIsSuccessful();

        $client->submitForm('Creer la requete', [
            'name' => 'Protected endpoint',
            'method' => 'GET',
            'url' => 'https://api.example.test/protected',
        ]);

        self::assertResponseRedirects();
        $client->followRedirect();
        self::assertResponseIsSuccessful();

        $client->submitForm('Envoyer');
        self::assertResponseRedirects();
        $client->followRedirect();

        $content = html_entity_decode($client->getResponse()->getContent());
        self::assertStringContainsString("Statut d'execution", $content);
        self::assertStringContainsString('Execution OK', $content);
        self::assertStringContainsString('Erreur metier renvoyee par l\'API', $content);
        self::assertStringContainsString('Vous devez etre connecte', $content);
    }

    /**
     * @return array{0: User, 1: CollectionEntity}
     */
    private function createProjectContext(): array
    {
        $user = $this->createUser('request-flow@test.local');

        $workspace = (new Workspace())
            ->setName('Equipe API')
            ->setOwner($user);

        $project = (new Project())
            ->setWorkspace($workspace)
            ->setName('Client REST')
            ->setCreatedBy($user);

        $collection = (new CollectionEntity())
            ->setProject($project)
            ->setName('Users');

        $this->entityManager->persist($workspace);
        $this->entityManager->persist($project);
        $this->entityManager->persist($collection);
        $this->entityManager->persist(
            (new WorkspaceMember())->setWorkspace($workspace)->setUser($user)->setRole(WorkspaceMember::ROLE_OWNER)
        );
        $this->entityManager->persist(
            (new ProjectMember())->setProject($project)->setUser($user)->setRole(ProjectMember::ROLE_MANAGER)
        );
        $this->entityManager->flush();

        return [$user, $collection];
    }
}
