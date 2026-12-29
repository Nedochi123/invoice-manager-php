<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Account\User;
use App\Billing\Client;
use App\Billing\Invoice;
use App\Billing\InvoiceLine;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;

/** Client 1 and invoice 1 belong to someone else. The answer is "not found", so it does not even show that they exist. */
final class PrivateDataTest extends ApiTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $someoneElse = new User('someone-else@example.com');
        $theirClient = new Client($someoneElse, 'Private Ltd', 'private@example.com');
        $theirInvoice = new Invoice($theirClient, new DateTimeImmutable('2020-01-01'));
        $theirInvoice->addLine(new InvoiceLine('Secret work', 1, 900_00));
        $theirInvoice->send(new DateTimeImmutable());
        foreach ([$someoneElse, $theirClient, $theirInvoice] as $row) {
            $this->database->persist($row);
        }
        $this->database->flush();
        $this->database->clear();
    }

    /** @return array<string, array{string, string, array<string, mixed>}> */
    public static function attempts(): array
    {
        $invoice = ['dueOn' => '2027-01-15', 'lines' => [['description' => 'Mine now', 'quantity' => 1, 'unitPrice' => 1]]];

        return [
            'open' => ['GET', '/api/invoices/1', []],
            'edit' => ['PUT', '/api/invoices/1', $invoice],
            'send' => ['POST', '/api/invoices/1/send', []],
            'cancel' => ['POST', '/api/invoices/1/cancel', []],
            'pay' => ['POST', '/api/invoices/1/payments', ['amount' => 1]],
            'invoice their client' => ['POST', '/api/clients/1/invoices', $invoice],
        ];
    }

    /** @param array<string, mixed> $data */
    #[DataProvider('attempts')]
    public function testSomeoneElsesDataIsNotFound(string $method, string $url, array $data): void
    {
        $this->request($method, $url, $data);

        self::assertResponseStatusCodeSame(404);
    }

    public function testSomeoneElsesDataIsNotListedOrCounted(): void
    {
        foreach (['/api/clients', '/api/invoices'] as $url) {
            $this->client->request('GET', $url);
            self::assertSame([], $this->answer());
        }

        $this->client->request('GET', '/api/summary');
        self::assertSame(['owed' => 0, 'overdue' => 0, 'paidThisMonth' => 0], $this->answer());
    }
}
