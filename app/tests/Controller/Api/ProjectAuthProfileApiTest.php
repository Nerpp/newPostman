<?php

namespace App\Tests\Controller\Api;

use App\Entity\CollectionEntity;
use App\Entity\Project;
use App\Entity\ProjectMember;
use App\Entity\User;
use App\Entity\Workspace;
use App\Entity\WorkspaceMember;
use App\Tests\Api\ApiWebTestCase;

class ProjectAuthProfileApiTest extends ApiWebTestCase
{
    public function testProjectManagerCanCreateAndReadAuthProfileWithoutExposingSecrets(): void
    {
        [$manager, $project] = $this->createManagedProject('auth-manager@test.local');
        $client = $this->createAuthenticatedClient($manager);

        $client->jsonRequest('POST', sprintf('/api/projects/%d/auth-profiles', $project->getId()), [
            'name' => 'Mobile bearer',
            'type' => 'bearer',
            'description' => 'Token prod',
            'config' => [
                'type' => 'bearer',
                'token' => 'super-secret-token',
            ],
        ]);

        self::assertResponseStatusCodeSame(201);
        $payload = $this->responseData($client);
        $profileId = $payload['id'];

        self::assertSame('Mobile bearer', $payload['name']);
        self::assertSame('bearer', $payload['type']);
        self::assertNull($payload['configPreview']['token']);
        self::assertTrue($payload['configPreview']['tokenMasked']);
        self::assertStringNotContainsString('super-secret-token', $client->getResponse()->getContent());

        $client->request('GET', sprintf('/api/auth-profiles/%d', $profileId));
        self::assertResponseIsSuccessful();
        self::assertStringNotContainsString('super-secret-token', $client->getResponse()->getContent());

        $client->request('GET', sprintf('/api/projects/%d/auth-profiles', $project->getId()));
        self::assertResponseIsSuccessful();
        $items = $this->responseData($client);
        self::assertCount(1, $items);
        self::assertNull($items[0]['configPreview']['token']);

        $client->jsonRequest('PATCH', sprintf('/api/auth-profiles/%d', $profileId), [
            'name' => 'Mobile bearer v2',
        ]);
        self::assertResponseIsSuccessful();
        $updated = $this->responseData($client);
        self::assertSame('Mobile bearer v2', $updated['name']);
        self::assertNull($updated['configPreview']['token']);
    }

    public function testCannotUseAuthProfileFromAnotherProject(): void
    {
        [$manager, $projectA, $collectionA] = $this->createManagedProjectWithCollection('auth-a@test.local');
        [, $projectB, $collectionB] = $this->createManagedProjectWithCollection('auth-b@test.local', $manager);

        $client = $this->createAuthenticatedClient($manager);

        $client->jsonRequest('POST', sprintf('/api/projects/%d/auth-profiles', $projectA->getId()), [
            'name' => 'Foreign bearer',
            'type' => 'bearer',
            'config' => [
                'type' => 'bearer',
                'token' => 'secret-a',
            ],
        ]);
        self::assertResponseStatusCodeSame(201);
        $profileId = $this->responseData($client)['id'];

        $client->jsonRequest('POST', sprintf('/api/collections/%d/requests', $collectionB->getId()), [
            'name' => 'Cross project request',
            'method' => 'GET',
            'url' => 'https://api.example.test/cross',
            'authMode' => 'project_profile',
            'authProfileId' => $profileId,
        ]);

        self::assertResponseStatusCodeSame(400);
        $payload = $this->responseJson($client);
        self::assertSame('bad_request', $payload['error']['code']);
        self::assertStringContainsString('same project', strtolower($payload['error']['message']));
    }

    /**
     * @return array{0: User, 1: Project}
     */
    private function createManagedProject(string $email, ?User $owner = null): array
    {
        $manager = $owner ?? $this->createUser($email);

        $workspace = (new Workspace())
            ->setName('Workspace Auth')
            ->setOwner($manager);

        $project = (new Project())
            ->setWorkspace($workspace)
            ->setName('Project Auth')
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

    /**
     * @return array{0: User, 1: Project, 2: CollectionEntity}
     */
    private function createManagedProjectWithCollection(string $email, ?User $owner = null): array
    {
        [$manager, $project] = $this->createManagedProject($email, $owner);

        $collection = (new CollectionEntity())
            ->setProject($project)
            ->setName('Collection Auth');

        $this->entityManager->persist($collection);
        $this->entityManager->flush();

        return [$manager, $project, $collection];
    }
}
