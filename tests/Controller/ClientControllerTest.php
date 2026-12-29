<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use PHPUnit\Framework\Attributes\DataProvider;

final class ClientControllerTest extends ApiTestCase
{
    public function testClientsAreSavedAndListedByName(): void
    {
        $this->post(['name' => 'Zuma Foods', 'email' => 'hello@zuma.example', 'phone' => '0800 000 0000'], '/api/clients');
        self::assertResponseStatusCodeSame(201);
        $this->post(['name' => 'Ada Stores', 'email' => 'ada@example.com'], '/api/clients');

        $this->client->request('GET', '/api/clients');

        self::assertSame([
            ['id' => 2, 'name' => 'Ada Stores', 'email' => 'ada@example.com', 'phone' => null],
            ['id' => 1, 'name' => 'Zuma Foods', 'email' => 'hello@zuma.example', 'phone' => '0800 000 0000'],
        ], $this->answer());
    }

    /** @return array<string, array{array<string, mixed>, string}> */
    public static function badClients(): array
    {
        return [
            'blank name' => [['name' => ' ', 'email' => 'ada@example.com'], 'name'],
            'not an email' => [['name' => 'Ada', 'email' => 'ada at example'], 'email'],
        ];
    }

    /** @param array<string, mixed> $data */
    #[DataProvider('badClients')]
    public function testItRefusesABadClient(array $data, string $field): void
    {
        $this->post($data, '/api/clients');

        self::assertResponseStatusCodeSame(422);
        self::assertSame([$field], array_column($this->answer()['violations'], 'propertyPath'));
    }
}
