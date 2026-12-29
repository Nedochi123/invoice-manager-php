<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Account\User;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class SignInTest extends ApiTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $user = new User('sign-in@example.com');
        $user->changePasswordHash(self::getContainer()->get(UserPasswordHasherInterface::class)->hashPassword($user, 'correct horse'));
        $this->database->persist($user);
        $this->database->persist(new User('locked@example.com'));
        $this->database->flush();
        $this->client->getCookieJar()->clear();
        self::getContainer()->get('cache.rate_limiter')->clear();
    }

    /** @return array<string, array{string, string}> */
    public static function privateAddresses(): array
    {
        return [
            'me' => ['GET', '/api/me'],
            'summary' => ['GET', '/api/summary'],
            'clients' => ['GET', '/api/clients'],
            'new client' => ['POST', '/api/clients'],
            'invoices' => ['GET', '/api/invoices'],
            'one invoice' => ['GET', '/api/invoices/1'],
            'new invoice' => ['POST', '/api/clients/1/invoices'],
            'edit' => ['PUT', '/api/invoices/1'],
            'send' => ['POST', '/api/invoices/1/send'],
            'cancel' => ['POST', '/api/invoices/1/cancel'],
            'pay' => ['POST', '/api/invoices/1/payments'],
        ];
    }

    #[DataProvider('privateAddresses')]
    public function testNothingOpensWithoutSigningIn(string $method, string $url): void
    {
        $this->client->request($method, $url);

        self::assertResponseStatusCodeSame(401);
    }

    public function testSigningInAndOut(): void
    {
        $this->signIn('Sign-In@example.com', 'correct horse');
        self::assertResponseIsSuccessful();

        $this->client->request('GET', '/api/me');
        self::assertSame(['email' => 'sign-in@example.com'], $this->answer());

        $this->client->request('POST', '/api/logout');
        $this->client->request('GET', '/api/me');
        self::assertResponseStatusCodeSame(401);
    }

    public function testAWrongPasswordIsRefused(): void
    {
        $this->signIn('sign-in@example.com', 'wrong');

        self::assertResponseStatusCodeSame(401);
    }

    public function testAnAccountWithoutAPasswordIsLocked(): void
    {
        $this->signIn('locked@example.com', '!');

        self::assertResponseStatusCodeSame(401);
    }

    public function testTooManyWrongPasswordsBlocksEvenTheRightOne(): void
    {
        for ($try = 1; $try <= 5; ++$try) {
            $this->signIn('sign-in@example.com', 'wrong');
        }

        $this->signIn('sign-in@example.com', 'correct horse');

        self::assertResponseStatusCodeSame(401);
        self::assertStringContainsString('Too many', $this->answer()['error']);
    }

    private function signIn(string $email, string $password): void
    {
        $this->post(['email' => $email, 'password' => $password], '/api/login');
    }
}
