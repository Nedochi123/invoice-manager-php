<?php

declare(strict_types=1);

namespace App\Account;

use App\Repository\UserRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/** Someone who can sign in. They own their clients, and so those clients' invoices. */
#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'app_user')]
final class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    /** Matches no password, so nobody can sign in until a real one is set. */
    private const string LOCKED = '!';

    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180, unique: true)]
    public readonly string $email;

    #[ORM\Column]
    private string $passwordHash = self::LOCKED;

    public function __construct(string $email)
    {
        $this->email = self::normalise($email);
    }

    /** Ada@Example.com and ada@example.com are the same person. */
    public static function normalise(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    public function changePasswordHash(string $hash): void
    {
        $this->passwordHash = $hash;
    }

    public function getPassword(): string
    {
        return $this->passwordHash;
    }

    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    public function getRoles(): array
    {
        return ['ROLE_USER'];
    }
}
