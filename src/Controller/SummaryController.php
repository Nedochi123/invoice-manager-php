<?php

declare(strict_types=1);

namespace App\Controller;

use App\Account\User;
use App\Billing\Summary;
use App\Repository\InvoiceRepository;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final readonly class SummaryController
{
    public function __construct(private InvoiceRepository $invoices, private ClockInterface $clock)
    {
    }

    #[Route('/api/summary', methods: ['GET'])]
    public function show(#[CurrentUser] User $user): JsonResponse
    {
        return new JsonResponse(Summary::of($this->invoices->sent($user), $this->clock->now()));
    }
}
