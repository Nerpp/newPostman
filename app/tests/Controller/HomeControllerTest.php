<?php

namespace App\Tests\Controller;

use App\Entity\Project;
use App\Entity\Workspace;
use App\Tests\Api\ApiWebTestCase;

class HomeControllerTest extends ApiWebTestCase
{
    public function testAuthenticatedUserArrivesOnDashboardAndCanCreateFirstProject(): void
    {
        $user = $this->createUser('dashboard@test.local');
        $client = $this->createAuthenticatedClient($user);

        $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertStringContainsString("Tu n'as encore aucun projet", $client->getResponse()->getContent());

        $client->submitForm('Creer mon premier projet', [
            'workspace_name' => 'Client Alpha',
            'project_name' => 'Site vitrine',
        ]);

        self::assertResponseRedirects('/');
        $client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Bonjour dashboard@test.local', $client->getResponse()->getContent());
        self::assertStringContainsString('Site vitrine', $client->getResponse()->getContent());
        self::assertCount(1, $this->entityManager->getRepository(Workspace::class)->findAll());
        self::assertCount(1, $this->entityManager->getRepository(Project::class)->findAll());
    }
}
