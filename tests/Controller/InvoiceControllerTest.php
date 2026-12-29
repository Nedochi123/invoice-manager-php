<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Billing\Client;
use App\Billing\Invoice;
use App\Billing\InvoiceLine;
use DateTimeImmutable;

final class InvoiceControllerTest extends ApiTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->database->persist(new Client($this->user, 'Ada Stores', 'ada@example.com'));
        $this->database->flush();
    }

    public function testAnInvoiceNeedsARealClient(): void
    {
        $this->post($this->flyerFor(100), '/api/clients/99/invoices');

        self::assertResponseStatusCodeSame(404);
        self::assertSame(['error' => 'Client not found.'], $this->answer());
    }

    public function testACreatedInvoiceIsSavedAndCanBeOpenedAgain(): void
    {
        $this->post(['dueOn' => '2099-01-15', 'lines' => [
            ['description' => 'Logo design', 'quantity' => 1, 'unitPrice' => 80_000_00],
            ['description' => 'Flyer', 'quantity' => 3, 'unitPrice' => 15_000_00],
        ]]);

        self::assertResponseStatusCodeSame(201);
        $expected = [
            'id' => 1,
            'client' => ['id' => 1, 'name' => 'Ada Stores'],
            'status' => 'draft',
            'dueOn' => '2099-01-15',
            'lines' => [
                ['description' => 'Logo design', 'quantity' => 1, 'unitPrice' => 80_000_00, 'total' => 80_000_00],
                ['description' => 'Flyer', 'quantity' => 3, 'unitPrice' => 15_000_00, 'total' => 45_000_00],
            ],
            'payments' => [],
            'total' => 125_000_00,
            'paid' => 0,
            'owed' => 125_000_00,
        ];
        self::assertSame($expected, $this->answer());

        $this->client->request('GET', '/api/invoices/1');
        self::assertResponseIsSuccessful();
        self::assertSame($expected, $this->answer());
    }

    public function testPaymentsAreSavedWithTheInvoice(): void
    {
        $invoice = new Invoice($this->database->getReference(Client::class, 1), new DateTimeImmutable('2099-01-15'));
        $invoice->addLine(new InvoiceLine('Website design', 1, 250_000_00));
        $invoice->send(new DateTimeImmutable());
        $invoice->recordPayment(100_000_00, new DateTimeImmutable());
        $this->database->persist($invoice);
        $this->database->flush();
        $this->database->clear();

        $this->client->request('GET', '/api/invoices/1');

        self::assertSame(100_000_00, $this->answer()['paid']);
        self::assertSame(150_000_00, $this->answer()['owed']);
    }

    public function testTheListShowsTheNewestFirst(): void
    {
        $this->post(['dueOn' => '2099-01-15', 'lines' => [['description' => 'First', 'quantity' => 1, 'unitPrice' => 100]]]);
        $this->post(['dueOn' => '2099-01-15', 'lines' => [['description' => 'Second', 'quantity' => 1, 'unitPrice' => 200]]]);

        $this->client->request('GET', '/api/invoices');

        self::assertResponseIsSuccessful();
        self::assertSame([2, 1], array_column($this->answer(), 'id'));
    }

    public function testABadInvoiceIsNotSaved(): void
    {
        $this->post(['dueOn' => '2099-01-15', 'lines' => []]);
        self::assertResponseStatusCodeSame(422);

        $this->client->request('GET', '/api/invoices');
        self::assertSame([], $this->answer());
    }

    public function testAnUnknownInvoiceIsNotFound(): void
    {
        $this->client->request('GET', '/api/invoices/99');

        self::assertResponseStatusCodeSame(404);
        self::assertSame(['error' => 'Invoice not found.'], $this->answer());
    }

    public function testAPaymentLowersWhatIsOwed(): void
    {
        $this->post($this->flyerFor(50_000_00));
        $this->post([], '/api/invoices/1/send');
        $this->post(['amount' => 20_000_00], '/api/invoices/1/payments');

        self::assertResponseStatusCodeSame(201);
        self::assertSame(30_000_00, $this->answer()['owed']);

        $this->client->request('GET', '/api/invoices/1');
        self::assertSame(20_000_00, $this->answer()['paid']);
    }

    public function testPayingExactlyWhatIsOwedIsAllowed(): void
    {
        $this->post($this->flyerFor(50_000_00));
        $this->post([], '/api/invoices/1/send');
        $this->post(['amount' => 50_000_00], '/api/invoices/1/payments');

        self::assertResponseStatusCodeSame(201);
        self::assertSame(0, $this->answer()['owed']);
    }

    public function testPayingTooMuchIsRefusedAndNotSaved(): void
    {
        $this->post($this->flyerFor(50_000_00));
        $this->post([], '/api/invoices/1/send');
        $this->post(['amount' => 50_000_01], '/api/invoices/1/payments');

        self::assertResponseStatusCodeSame(409);
        self::assertSame(['error' => 'A payment cannot be more than what is owed.'], $this->answer());

        $this->client->request('GET', '/api/invoices/1');
        self::assertSame(0, $this->answer()['paid']);
    }

    public function testAPaymentOfZeroIsRefused(): void
    {
        $this->post($this->flyerFor(50_000_00));
        $this->post([], '/api/invoices/1/send');
        $this->post(['amount' => 0], '/api/invoices/1/payments');

        self::assertResponseStatusCodeSame(422);
    }

    public function testAPaymentForAnUnknownInvoiceIsNotFound(): void
    {
        $this->post(['amount' => 100], '/api/invoices/99/payments');

        self::assertResponseStatusCodeSame(404);
        self::assertSame(['error' => 'Invoice not found.'], $this->answer());
    }

    /** @return array<string, mixed> */
    private function flyerFor(int $price): array
    {
        return ['dueOn' => '2099-01-15', 'lines' => [['description' => 'Flyer', 'quantity' => 1, 'unitPrice' => $price]]];
    }

    /** @param array<string, mixed> $data */
    protected function post(array $data, string $url = '/api/clients/1/invoices'): void
    {
        parent::post($data, $url);
    }
}
