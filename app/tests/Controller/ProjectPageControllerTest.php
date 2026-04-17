<?php

namespace App\Tests\Controller;

use App\Entity\Project;
use App\Entity\ProjectMember;
use App\Entity\User;
use App\Entity\Workspace;
use App\Entity\WorkspaceMember;
use App\Tests\Api\ApiWebTestCase;

class ProjectPageControllerTest extends ApiWebTestCase
{
    public function testUserCanOpenProjectFromDashboardAndCreateCollection(): void
    {
        $user = $this->createUser('project-page@test.local');

        $workspace = (new Workspace())
            ->setName('Equipe Produit')
            ->setOwner($user);

        $project = (new Project())
            ->setWorkspace($workspace)
            ->setName('Refonte dashboard')
            ->setDescription('Projet principal')
            ->setCreatedBy($user);

        $this->entityManager->persist($workspace);
        $this->entityManager->persist($project);
        $this->entityManager->persist(
            (new WorkspaceMember())->setWorkspace($workspace)->setUser($user)->setRole(WorkspaceMember::ROLE_OWNER)
        );
        $this->entityManager->persist(
            (new ProjectMember())->setProject($project)->setUser($user)->setRole(ProjectMember::ROLE_MANAGER)
        );
        $this->entityManager->flush();

        $client = $this->createAuthenticatedClient($user);
        $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('/projects/'.$project->getId(), $client->getResponse()->getContent());

        $client->request('GET', '/projects/'.$project->getId());

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Refonte dashboard', $client->getResponse()->getContent());
        self::assertStringContainsString('Projet principal', $client->getResponse()->getContent());

        $client->submitForm('Ajouter la collection', [
            'name' => 'Authentification',
            'description' => 'Endpoints de login',
        ]);

        self::assertResponseRedirects('/projects/'.$project->getId());
        $client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Authentification', $client->getResponse()->getContent());
    }

    public function testUserCannotOpenProjectWithoutMembership(): void
    {
        $owner = $this->createUser('owner-project@test.local');
        $outsider = $this->createUser('outsider-project@test.local');

        $workspace = (new Workspace())
            ->setName('Workspace prive')
            ->setOwner($owner);

        $project = (new Project())
            ->setWorkspace($workspace)
            ->setName('Projet prive')
            ->setCreatedBy($owner);

        $this->entityManager->persist($workspace);
        $this->entityManager->persist($project);
        $this->entityManager->persist(
            (new WorkspaceMember())->setWorkspace($workspace)->setUser($owner)->setRole(WorkspaceMember::ROLE_OWNER)
        );
        $this->entityManager->persist(
            (new ProjectMember())->setProject($project)->setUser($owner)->setRole(ProjectMember::ROLE_MANAGER)
        );
        $this->entityManager->flush();

        $client = $this->createAuthenticatedClient($outsider);
        $client->request('GET', '/projects/'.$project->getId());

        self::assertResponseStatusCodeSame(403);
    }
}
