<?php

declare(strict_types=1);

namespace App\Controller;

use App\Account\User;
use LogicException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final readonly class AccountController
{
    /** Symfony checks the password first (see security.yaml), so only a signed-in person gets here. */
    #[Route('/api/login', name: 'api_login', methods: ['POST'], format: 'json')]
    #[Route('/api/me', methods: ['GET'], format: 'json')]
    public function me(#[CurrentUser] User $user): JsonResponse
    {
        return new JsonResponse(['email' => $user->email]);
    }

    #[Route('/api/logout', name: 'api_logout', methods: ['POST'])]
    public function logout(): never
    {
        throw new LogicException('Symfony signs the person out before this runs.');
    }
}
