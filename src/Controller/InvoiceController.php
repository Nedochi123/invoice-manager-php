<?php

declare(strict_types=1);

namespace App\Controller;

use App\Account\User;
use App\Billing\Invoice;
use App\Billing\InvoiceLine;
use App\Billing\Payment;
use App\Input\InvoiceInput;
use App\Input\PaymentInput;
use App\Repository\ClientRepository;
use App\Repository\InvoiceRepository;
use DomainException;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final readonly class InvoiceController
{
    public function __construct(
        private InvoiceRepository $invoices,
        private ClientRepository $clients,
        private ClockInterface $clock,
    ) {
    }

    #[Route('/api/invoices', methods: ['GET'])]
    public function list(#[CurrentUser] User $user): JsonResponse
    {
        return new JsonResponse(array_map($this->toArray(...), $this->invoices->newestFirst($user)));
    }

    #[Route('/api/invoices/{id<\d+>}', methods: ['GET'])]
    public function show(int $id, #[CurrentUser] User $user): JsonResponse
    {
        return $this->answer($this->invoices->findOf($user, $id));
    }

    #[Route('/api/clients/{clientId<\d+>}/invoices', methods: ['POST'], format: 'json')]
    public function create(int $clientId, #[CurrentUser] User $user, #[MapRequestPayload] InvoiceInput $input): JsonResponse
    {
        $client = $this->clients->findOf($user, $clientId);

        if ($client === null) {
            return $this->notFound('Client');
        }

        $invoice = $input->toInvoiceFor($client);
        $this->invoices->save($invoice);

        return $this->answer($invoice, 201);
    }

    #[Route('/api/invoices/preview', methods: ['POST'], format: 'json')]
    public function preview(#[MapRequestPayload] InvoiceInput $input): JsonResponse
    {
        return new JsonResponse(['total' => InvoiceLine::totalOf($input->toLines())]);
    }

    #[Route('/api/invoices/{id<\d+>}', methods: ['PUT'], format: 'json')]
    public function edit(int $id, #[CurrentUser] User $user, #[MapRequestPayload] InvoiceInput $input): JsonResponse
    {
        return $this->change($user, $id, static fn (Invoice $invoice) => $invoice->rewrite($input->dueDate(), $input->toLines()));
    }

    #[Route('/api/invoices/{id<\d+>}/send', methods: ['POST'])]
    public function send(int $id, #[CurrentUser] User $user): JsonResponse
    {
        return $this->change($user, $id, fn (Invoice $invoice) => $invoice->send($this->clock->now()));
    }

    #[Route('/api/invoices/{id<\d+>}/cancel', methods: ['POST'])]
    public function cancel(int $id, #[CurrentUser] User $user): JsonResponse
    {
        return $this->change($user, $id, fn (Invoice $invoice) => $invoice->cancel($this->clock->now()));
    }

    #[Route('/api/invoices/{id<\d+>}/payments', methods: ['POST'], format: 'json')]
    public function pay(int $id, #[CurrentUser] User $user, #[MapRequestPayload] PaymentInput $input): JsonResponse
    {
        return $this->change($user, $id, fn (Invoice $invoice) => $invoice->recordPayment($input->amount, $this->clock->now()), 201);
    }

    /** @param callable(Invoice): void $change */
    private function change(User $user, int $id, callable $change, int $status = 200): JsonResponse
    {
        try {
            return $this->answer($this->invoices->change($user, $id, $change), $status);
        } catch (DomainException $problem) {
            return new JsonResponse(['error' => $problem->getMessage()], 409);
        }
    }

    private function answer(?Invoice $invoice, int $status = 200): JsonResponse
    {
        return $invoice === null ? $this->notFound('Invoice') : new JsonResponse($this->toArray($invoice), $status);
    }

    private function notFound(string $what): JsonResponse
    {
        return new JsonResponse(['error' => $what.' not found.'], 404);
    }

    /** @return array<string, mixed> */
    private function toArray(Invoice $invoice): array
    {
        return [
            'id' => $invoice->id(),
            'client' => ['id' => $invoice->client->id(), 'name' => $invoice->client->name],
            'status' => $invoice->status($this->clock->now())->value,
            'dueOn' => $invoice->dueOn->format('Y-m-d'),
            'lines' => array_map(static fn (InvoiceLine $line): array => [
                'description' => $line->description,
                'quantity' => $line->quantity,
                'unitPrice' => $line->unitPrice,
                'total' => $line->total(),
            ], $invoice->lines()),
            'payments' => array_map(static fn (Payment $payment): array => [
                'amount' => $payment->amount,
                'paidOn' => $payment->paidAt->format('Y-m-d'),
            ], $invoice->payments()),
            'total' => $invoice->total(),
            'paid' => $invoice->amountPaid(),
            'owed' => $invoice->amountOwed(),
        ];
    }
}
