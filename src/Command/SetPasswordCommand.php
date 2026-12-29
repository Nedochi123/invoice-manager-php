<?php

declare(strict_types=1);

namespace App\Command;

use App\Account\User;
use App\Repository\UserRepository;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/** The only way to make an account: there is no public sign-up. */
#[AsCommand('app:set-password', 'Sets the password for an account, making the account if it is new.')]
final readonly class SetPasswordCommand
{
    private const int SHORTEST = 12;

    public function __construct(private UserRepository $users, private UserPasswordHasherInterface $hasher)
    {
    }

    public function __invoke(SymfonyStyle $io, #[Argument('The email used to sign in')] string $email): int
    {
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $io->error('That is not an email address.');

            return Command::FAILURE;
        }

        $password = (string) $io->askHidden('Password (at least '.self::SHORTEST.' characters, not shown as you type)');

        if (mb_strlen($password) < self::SHORTEST) {
            $io->error('The password needs at least '.self::SHORTEST.' characters.');

            return Command::FAILURE;
        }

        $user = $this->users->loadUserByIdentifier($email) ?? new User($email);
        $user->changePasswordHash($this->hasher->hashPassword($user, $password));
        $this->users->save($user);
        $io->success('You can now sign in as '.$user->email.'.');

        return Command::SUCCESS;
    }
}
