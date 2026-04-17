<?php

namespace App\Tests\Controller\Api;

use App\Entity\ApiRequest;
use App\Entity\CollectionEntity;
use App\Entity\CollectionFolder;
use App\Entity\Project;
use App\Entity\ProjectMember;
use App\Entity\User;
use App\Entity\Workspace;
use App\Entity\WorkspaceMember;
use App\Tests\Api\ApiWebTestCase;

class CollectionApiTest extends ApiWebTestCase
{
    public function testProjectManagerCanManageCollectionsFoldersRequestsAndVersions(): void
    {
        [$manager, $project] = $this->createManagedProject('manager@test.local');

        $client = $this->createAuthenticatedClient($manager);

        $client->jsonRequest('POST', sprintf('/api/projects/%d/collections', $project->getId()), [
            'name' => 'User API',
            'description' => 'Collection principale',
            'sortOrder' => 1,
        ]);

        self::assertResponseStatusCodeSame(201);
        $collectionPayload = $this->responseData($client);
        $collectionId = $collectionPayload['id'];

        $client->jsonRequest('POST', sprintf('/api/collections/%d/folders', $collectionId), [
            'name' => 'Authentication',
        ]);

        self::assertResponseStatusCodeSame(201);
        $folderPayload = $this->responseData($client);
        $folderId = $folderPayload['id'];

        $client->jsonRequest('POST', sprintf('/api/collections/%d/requests', $collectionId), [
            'name' => 'Login',
            'method' => 'POST',
            'url' => 'https://api.example.test/login',
            'folderId' => $folderId,
            'headers' => [
                ['key' => 'Authorization', 'value' => 'Bearer super-secret'],
            ],
            'auth' => [
                'type' => 'bearer',
                'token' => 'super-secret',
            ],
            'body' => [
                'mode' => 'json',
                'content' => ['email' => 'john@example.test'],
            ],
        ]);

        self::assertResponseStatusCodeSame(201);
        $requestPayload = $this->responseData($client);
        $requestId = $requestPayload['id'];

        self::assertNull($requestPayload['authConfig']['token']);
        self::assertTrue($requestPayload['headers'][0]['masked']);
        self::assertNull($requestPayload['headers'][0]['value']);

        $client->jsonRequest('PATCH', sprintf('/api/requests/%d', $requestId), [
            'name' => 'Login v2',
            'url' => 'https://api.example.test/v2/login',
        ]);

        self::assertResponseIsSuccessful();
        $updatedPayload = $this->responseData($client);
        self::assertSame('Login v2', $updatedPayload['name']);

        $client->request('GET', sprintf('/api/requests/%d/versions', $requestId));
        self::assertResponseIsSuccessful();
        $versionsPayload = $this->responseData($client);

        self::assertCount(2, $versionsPayload);
        self::assertSame(2, $versionsPayload[0]['versionNumber']);
        self::assertNull($versionsPayload[0]['snapshot']['authConfig']['token']);

        $client->request('GET', sprintf('/api/collections/%d', $collectionId));
        self::assertResponseIsSuccessful();
        $collectionShowPayload = $this->responseData($client);
        self::assertCount(1, $collectionShowPayload['folders']);
        self::assertCount(1, $collectionShowPayload['requests']);

        $client->jsonRequest('PATCH', sprintf('/api/folders/%d', $folderId), [
            'name' => 'Auth',
            'sortOrder' => 2,
        ]);
        self::assertResponseIsSuccessful();

        $client->jsonRequest('PATCH', sprintf('/api/collections/%d', $collectionId), [
            'name' => 'User API v2',
        ]);
        self::assertResponseIsSuccessful();

        $client->request('DELETE', sprintf('/api/requests/%d', $requestId));
        self::assertResponseStatusCodeSame(204);

        $client->request('DELETE', sprintf('/api/folders/%d', $folderId));
        self::assertResponseStatusCodeSame(204);

        $client->request('DELETE', sprintf('/api/collections/%d', $collectionId));
        self::assertResponseStatusCodeSame(204);

        self::assertNull($this->entityManager->getRepository(CollectionEntity::class)->find($collectionId));
        self::assertNull($this->entityManager->getRepository(CollectionFolder::class)->find($folderId));
        self::assertNull($this->entityManager->getRepository(ApiRequest::class)->find($requestId));
    }

    public function testProjectViewerCannotWriteCollectionResources(): void
    {
        $owner = $this->createUser('owner@test.local');
        $viewer = $this->createUser('viewer@test.local');

        $workspace = (new Workspace())
            ->setName('Workspace')
            ->setOwner($owner);

        $this->entityManager->persist($workspace);
        $this->entityManager->persist(
            (new WorkspaceMember())->setWorkspace($workspace)->setUser($owner)->setRole(WorkspaceMember::ROLE_OWNER)
        );
        $this->entityManager->persist(
            (new WorkspaceMember())->setWorkspace($workspace)->setUser($viewer)->setRole(WorkspaceMember::ROLE_MEMBER)
        );

        $project = (new Project())
            ->setWorkspace($workspace)
            ->setName('Read only project')
            ->setCreatedBy($owner);

        $this->entityManager->persist($project);
        $this->entityManager->persist(
            (new ProjectMember())->setProject($project)->setUser($owner)->setRole(ProjectMember::ROLE_MANAGER)
        );
        $this->entityManager->persist(
            (new ProjectMember())->setProject($project)->setUser($viewer)->setRole(ProjectMember::ROLE_MEMBER)
        );
        $this->entityManager->flush();

        $client = $this->createAuthenticatedClient($viewer);
        $client->jsonRequest('POST', sprintf('/api/projects/%d/collections', $project->getId()), [
            'name' => 'Forbidden',
        ]);

        self::assertResponseStatusCodeSame(403);
    }

    /**
     * @return array{0: User, 1: Project}
     */
    private function createManagedProject(string $email): array
    {
        $manager = $this->createUser($email);

        $workspace = (new Workspace())
            ->setName('Workspace API')
            ->setOwner($manager);

        $project = (new Project())
            ->setWorkspace($workspace)
            ->setName('Project API')
            ->setCreatedBy($manager);

        $this->entityManager->persist($workspace);
        $this->entityManager->persist($project);
        $this->entityManager->persist(
            (new WorkspaceMember())->setWorkspace($workspace)->setUser($manager)->setRole(WorkspaceMember::ROLE_OWNER)
        );
        $this->entityManager->persist(
            (new ProjectMember())->setProject($project)->setUser($manager)->setRole(ProjectMember::ROLE_MANAGER)
        );
        $this->entityManager->flush();

        return [$manager, $project];
    }
}
