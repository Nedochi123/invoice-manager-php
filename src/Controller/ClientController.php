<?php

declare(strict_types=1);

namespace App\Controller;

use App\Account\User;
use App\Billing\Client;
use App\Input\ClientInput;
use App\Repository\ClientRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final readonly class ClientController
{
    public function __construct(private ClientRepository $clients)
    {
    }

    #[Route('/api/clients', methods: ['GET'])]
    public function list(#[CurrentUser] User $user): JsonResponse
    {
        return new JsonResponse(array_map($this->toArray(...), $this->clients->byName($user)));
    }

    #[Route('/api/clients', methods: ['POST'], format: 'json')]
    public function create(#[CurrentUser] User $user, #[MapRequestPayload] ClientInput $input): JsonResponse
    {
        $client = $input->toClientOf($user);
        $this->clients->save($client);

        return new JsonResponse($this->toArray($client), 201);
    }

    /** @return array<string, mixed> */
    private function toArray(Client $client): array
    {
        return ['id' => $client->id(), 'name' => $client->name, 'email' => $client->email, 'phone' => $client->phone];
    }
}
