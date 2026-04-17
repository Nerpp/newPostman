<?php

namespace App\Tests\Controller\Api;

use App\Entity\Workspace;
use App\Entity\WorkspaceMember;
use App\Repository\ProjectMemberRepository;
use App\Repository\WorkspaceInvitationRepository;
use App\Repository\WorkspaceMemberRepository;
use App\Repository\WorkspaceRepository;
use App\Tests\Api\ApiWebTestCase;

class WorkspaceApiTest extends ApiWebTestCase
{
    public function testAuthenticatedUserCanCreateWorkspaceAndBecomesOwner(): void
    {
        $user = $this->createUser('owner@test.local');
        $client = $this->createAuthenticatedClient($user);

        $client->jsonRequest('POST', '/api/workspaces', [
            'name' => 'Acme Workspace',
        ]);

        self::assertResponseStatusCodeSame(201);
        $payload = $this->responseData($client);

        self::assertSame('Acme Workspace', $payload['name']);
        self::assertSame(WorkspaceMember::ROLE_OWNER, $payload['membershipRole']);

        $workspace = static::getContainer()->get(WorkspaceRepository::class)->find($payload['id']);
        self::assertInstanceOf(Workspace::class, $workspace);

        $membership = static::getContainer()->get(WorkspaceMemberRepository::class)->findOneByWorkspaceAndUser($workspace, $user);
        self::assertNotNull($membership);
        self::assertSame(WorkspaceMember::ROLE_OWNER, $membership->getRole());
    }

    public function testApiDocumentationEndpointExposesEnvelopeSummary(): void
    {
        $user = $this->createUser('docs@test.local');
        $client = $this->createAuthenticatedClient($user);

        $client->request('GET', '/api/docs');

        self::assertResponseIsSuccessful();
        $payload = $this->responseData($client);
        self::assertArrayHasKey('responseEnvelope', $payload);
        self::assertContains('GET /api/workspaces', $payload['resources']['workspaces']);
    }

    public function testWorkspaceCreationValidationErrorsUseStructuredEnvelope(): void
    {
        $user = $this->createUser('validation@test.local');
        $client = $this->createAuthenticatedClient($user);

        $client->jsonRequest('POST', '/api/workspaces', [
            'name' => '',
        ]);

        self::assertResponseStatusCodeSame(422);
        $payload = $this->responseJson($client);
        self::assertSame('validation_failed', $payload['error']['code']);
        self::assertSame('name', $payload['error']['details'][0]['field']);
    }

    public function testNonMemberCannotAccessWorkspace(): void
    {
        $owner = $this->createUser('owner@test.local');
        $outsider = $this->createUser('outsider@test.local');

        $workspace = (new Workspace())
            ->setName('Private Workspace')
            ->setOwner($owner);

        $membership = (new WorkspaceMember())
            ->setWorkspace($workspace)
            ->setUser($owner)
            ->setRole(WorkspaceMember::ROLE_OWNER);

        $this->entityManager->persist($workspace);
        $this->entityManager->persist($membership);
        $this->entityManager->flush();

        $client = $this->createAuthenticatedClient($outsider);
        $client->request('GET', sprintf('/api/workspaces/%d', $workspace->getId()));

        self::assertResponseStatusCodeSame(403);
    }

    public function testWorkspaceOwnerCanCreateProjectInviteAndAssignProjectMember(): void
    {
        $owner = $this->createUser('owner@test.local');
        $member = $this->createUser('member@test.local');

        $workspace = (new Workspace())
            ->setName('Ops Workspace')
            ->setOwner($owner);

        $ownerMembership = (new WorkspaceMember())
            ->setWorkspace($workspace)
            ->setUser($owner)
            ->setRole(WorkspaceMember::ROLE_OWNER);

        $memberMembership = (new WorkspaceMember())
            ->setWorkspace($workspace)
            ->setUser($member)
            ->setRole(WorkspaceMember::ROLE_MEMBER);

        $this->entityManager->persist($workspace);
        $this->entityManager->persist($ownerMembership);
        $this->entityManager->persist($memberMembership);
        $this->entityManager->flush();

        $client = $this->createAuthenticatedClient($owner);

        $client->jsonRequest('POST', sprintf('/api/workspaces/%d/projects', $workspace->getId()), [
            'name' => 'Project Atlas',
            'description' => 'Migration du back-office',
        ]);

        self::assertResponseStatusCodeSame(201);
        $projectPayload = $this->responseData($client);
        $projectId = $projectPayload['id'];

        $client->jsonRequest('POST', sprintf('/api/projects/%d/members', $projectId), [
            'userId' => $member->getId(),
            'role' => 'member',
        ]);

        self::assertResponseStatusCodeSame(201);

        $client->jsonRequest('POST', sprintf('/api/workspaces/%d/invitations', $workspace->getId()), [
            'email' => 'invitee@test.local',
            'role' => 'member',
            'projectIds' => [$projectId],
        ]);

        self::assertResponseStatusCodeSame(201);
        $invitationPayload = $this->responseData($client);
        self::assertSame([$projectId], $invitationPayload['projectIds']);

        $projectMembers = static::getContainer()->get(ProjectMemberRepository::class)->findByProject(
            $this->entityManager->getRepository(\App\Entity\Project::class)->find($projectId)
        );
        self::assertCount(2, $projectMembers);

        $invitations = static::getContainer()->get(WorkspaceInvitationRepository::class)->findByWorkspace($workspace);
        self::assertCount(1, $invitations);
        self::assertCount(1, $invitations[0]->getWorkspaceInvitationProjects());
    }
}
