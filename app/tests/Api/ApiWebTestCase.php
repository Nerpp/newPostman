<?php

namespace App\Tests\Api;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

abstract class ApiWebTestCase extends WebTestCase
{
    protected EntityManagerInterface $entityManager;
    protected UserPasswordHasherInterface $passwordHasher;

    protected function setUp(): void
    {
        parent::setUp();

        self::ensureKernelShutdown();
        static::bootKernel();

        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $this->passwordHasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $this->resetDatabase();
        self::ensureKernelShutdown();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->entityManager->close();
        unset($this->entityManager, $this->passwordHasher);
    }

    protected function createUser(string $email, string $password = '1234', array $roles = ['ROLE_USER']): User
    {
        $user = (new User())
            ->setEmail($email)
            ->setRoles($roles);
        $user->setPassword($this->passwordHasher->hashPassword($user, $password));

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }

    protected function createAuthenticatedClient(User $user): KernelBrowser
    {
        $client = static::createClient();
        $client->loginUser($user);

        return $client;
    }

    /** @return array<string, mixed> */
    protected function responseJson(KernelBrowser $client): array
    {
        return json_decode($client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
    }

    protected function responseData(KernelBrowser $client): mixed
    {
        $payload = $this->responseJson($client);

        return $payload['data'] ?? null;
    }

    private function resetDatabase(): void
    {
        $metadata = $this->entityManager->getMetadataFactory()->getAllMetadata();
        $connection = $this->entityManager->getConnection();
        $schemaTool = new SchemaTool($this->entityManager);

        $connection->executeStatement('SET FOREIGN_KEY_CHECKS=0');
        foreach ($connection->createSchemaManager()->listTableNames() as $tableName) {
            $connection->executeStatement(sprintf('DROP TABLE IF EXISTS `%s`', $tableName));
        }
        $connection->executeStatement('SET FOREIGN_KEY_CHECKS=1');

        if ([] !== $metadata) {
            $schemaTool->createSchema($metadata);
        }
    }
}
