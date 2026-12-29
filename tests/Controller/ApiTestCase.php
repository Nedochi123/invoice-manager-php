<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Account\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/** For tests that call the API: each one starts signed in, with an empty database of its own, kept in memory. */
abstract class ApiTestCase extends WebTestCase
{
    protected KernelBrowser $client;
    protected EntityManagerInterface $database;
    protected User $user;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->client->disableReboot(); // a restart between requests would empty the in-memory database
        $this->database = self::getContainer()->get(EntityManagerInterface::class);
        $this->database->getConfiguration()->setUseSchemaEditorApi(true);

        $tables = $this->database->getMetadataFactory()->getAllMetadata();
        $schema = new SchemaTool($this->database);
        $schema->dropSchema($tables);
        $schema->createSchema($tables);

        $this->user = new User('me@example.com');
        $this->database->persist($this->user);
        $this->database->flush();
        $this->client->loginUser($this->user);
    }

    /** @param array<string, mixed> $data */
    protected function post(array $data, string $url): void
    {
        $this->request('POST', $url, $data);
    }

    /** @param array<string, mixed> $data */
    protected function request(string $method, string $url, array $data): void
    {
        $this->client->request($method, $url, server: ['CONTENT_TYPE' => 'application/json'], content: json_encode($data, JSON_THROW_ON_ERROR));
    }

    /** @return array<mixed> */
    protected function answer(): array
    {
        return json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
    }
}
