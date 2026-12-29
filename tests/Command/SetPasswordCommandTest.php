<?php

declare(strict_types=1);

namespace App\Tests\Command;

use App\Account\User;
use App\Repository\UserRepository;
use App\Tests\Controller\ApiTestCase;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class SetPasswordCommandTest extends ApiTestCase
{
    public function testItMakesAnAccountAndLaterChangesItsPassword(): void
    {
        self::assertSame(0, $this->setPassword('Ada@Example.com', 'first password'));
        self::assertSame(0, $this->setPassword('ada@example.com', 'second password'));

        $user = $this->find('ada@example.com');
        self::assertNotNull($user);
        $hasher = self::getContainer()->get(UserPasswordHasherInterface::class);
        self::assertTrue($hasher->isPasswordValid($user, 'second password'));
        self::assertFalse($hasher->isPasswordValid($user, 'first password'));
    }

    public function testItRefusesAShortPassword(): void
    {
        self::assertSame(1, $this->setPassword('ada@example.com', 'short'));
        self::assertNull($this->find('ada@example.com'));
    }

    private function setPassword(string $email, string $password): int
    {
        $command = new CommandTester((new Application(self::$kernel))->find('app:set-password'));
        $command->setInputs([$password]);

        return $command->execute(['email' => $email]);
    }

    private function find(string $email): ?User
    {
        return self::getContainer()->get(UserRepository::class)->loadUserByIdentifier($email);
    }
}
