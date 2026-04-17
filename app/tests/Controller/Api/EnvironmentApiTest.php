<?php

namespace App\Tests\Controller\Api;

use App\Entity\Environment;
use App\Entity\EnvironmentVariable;
use App\Entity\Workspace;
use App\Entity\WorkspaceMember;
use App\Tests\Api\ApiWebTestCase;

class EnvironmentApiTest extends ApiWebTestCase
{
    public function testWorkspaceAdminCanManageEnvironmentAndSecretVariables(): void
    {
        $admin = $this->createUser('admin@test.local');

        $workspace = (new Workspace())
            ->setName('Workspace env')
            ->setOwner($admin);

        $this->entityManager->persist($workspace);
        $this->entityManager->persist(
            (new WorkspaceMember())->setWorkspace($workspace)->setUser($admin)->setRole(WorkspaceMember::ROLE_OWNER)
        );
        $this->entityManager->flush();

        $client = $this->createAuthenticatedClient($admin);

        $client->jsonRequest('POST', sprintf('/api/workspaces/%d/environments', $workspace->getId()), [
            'name' => 'Local',
            'description' => 'Variables locales',
        ]);

        self::assertResponseStatusCodeSame(201);
        $environmentPayload = $this->responseData($client);
        $environmentId = $environmentPayload['id'];

        $client->jsonRequest('POST', sprintf('/api/environments/%d/variables', $environmentId), [
            'keyName' => 'API_TOKEN',
            'value' => 'super-secret-token',
            'isSecret' => true,
            'enabled' => true,
        ]);

        self::assertResponseStatusCodeSame(201);
        $variablePayload = $this->responseData($client);
        $variableId = $variablePayload['id'];

        self::assertNull($variablePayload['value']);
        self::assertTrue($variablePayload['hasValue']);
        self::assertTrue($variablePayload['isSecret']);

        $client->request('GET', sprintf('/api/environments/%d', $environmentId));
        self::assertResponseIsSuccessful();
        $environmentShowPayload = $this->responseData($client);
        self::assertCount(1, $environmentShowPayload['variables']);
        self::assertNull($environmentShowPayload['variables'][0]['value']);

        $client->jsonRequest('PATCH', sprintf('/api/environment-variables/%d', $variableId), [
            'keyName' => 'API_BASE_URL',
            'value' => 'https://api.example.test',
            'isSecret' => false,
        ]);

        self::assertResponseIsSuccessful();
        $updatedVariablePayload = $this->responseData($client);
        self::assertSame('API_BASE_URL', $updatedVariablePayload['keyName']);
        self::assertSame('https://api.example.test', $updatedVariablePayload['value']);

        $client->jsonRequest('PATCH', sprintf('/api/environments/%d', $environmentId), [
            'name' => 'Development',
        ]);
        self::assertResponseIsSuccessful();

        $client->request('DELETE', sprintf('/api/environment-variables/%d', $variableId));
        self::assertResponseStatusCodeSame(204);

        $client->request('DELETE', sprintf('/api/environments/%d', $environmentId));
        self::assertResponseStatusCodeSame(204);

        self::assertNull($this->entityManager->getRepository(Environment::class)->find($environmentId));
        self::assertNull($this->entityManager->getRepository(EnvironmentVariable::class)->find($variableId));
    }

    public function testWorkspaceMemberCannotManageEnvironment(): void
    {
        $owner = $this->createUser('owner@test.local');
        $member = $this->createUser('member@test.local');

        $workspace = (new Workspace())
            ->setName('Workspace env')
            ->setOwner($owner);

        $this->entityManager->persist($workspace);
        $this->entityManager->persist(
            (new WorkspaceMember())->setWorkspace($workspace)->setUser($owner)->setRole(WorkspaceMember::ROLE_OWNER)
        );
        $this->entityManager->persist(
            (new WorkspaceMember())->setWorkspace($workspace)->setUser($member)->setRole(WorkspaceMember::ROLE_MEMBER)
        );
        $this->entityManager->flush();

        $client = $this->createAuthenticatedClient($member);
        $client->jsonRequest('POST', sprintf('/api/workspaces/%d/environments', $workspace->getId()), [
            'name' => 'Forbidden',
        ]);

        self::assertResponseStatusCodeSame(403);
    }
}
