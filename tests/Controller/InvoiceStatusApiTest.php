<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Billing\Client;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;

final class InvoiceStatusApiTest extends ApiTestCase
{
    use ClockSensitiveTrait;

    protected function setUp(): void
    {
        parent::setUp();

        self::mockTime('2027-01-10 12:00');
        $this->database->persist(new Client($this->user, 'Ada Stores', 'ada@example.com'));
        $this->database->flush();
        $this->create('2027-01-15', 500_00);
    }

    public function testADraftCanBeEditedAndTheOldLinesGo(): void
    {
        $this->request('PUT', '/api/invoices/1', $this->invoice('2027-02-01', 700_00));
        self::assertResponseIsSuccessful();

        $this->database->clear();
        $this->client->request('GET', '/api/invoices/1');
        self::assertSame('2027-02-01', $this->answer()['dueOn']);
        self::assertSame([700_00], array_column($this->answer()['lines'], 'total'));
    }

    public function testASentInvoiceCanOnlyBeCancelled(): void
    {
        $this->post([], '/api/invoices/1/send');
        self::assertSame('sent', $this->answer()['status']);

        $this->request('PUT', '/api/invoices/1', $this->invoice('2027-02-01', 700_00));
        self::assertResponseStatusCodeSame(409);
        self::assertSame(['error' => 'Only a draft can be edited.'], $this->answer());

        $this->post([], '/api/invoices/1/cancel');
        self::assertSame('cancelled', $this->answer()['status']);
    }

    public function testTheSummaryCountsOnlySentInvoices(): void
    {
        $this->create('2027-01-09', 300_00); // 2: already past its due date
        $this->create('2027-01-20', 900_00); // 3: stays a draft
        $this->create('2027-01-20', 800_00); // 4: cancelled
        foreach ([1, 2, 4] as $id) {
            $this->post([], "/api/invoices/$id/send");
        }
        $this->post([], '/api/invoices/4/cancel');
        $this->post(['amount' => 200_00], '/api/invoices/1/payments');

        self::assertSame(['owed' => 600_00, 'overdue' => 300_00, 'paidThisMonth' => 200_00], $this->summary());

        self::mockTime('2027-02-01 12:00');
        self::assertSame(['owed' => 600_00, 'overdue' => 600_00, 'paidThisMonth' => 0], $this->summary());
    }

    /** @return array<mixed> */
    private function summary(): array
    {
        $this->client->request('GET', '/api/summary');

        return $this->answer();
    }

    private function create(string $dueOn, int $price): void
    {
        $this->post($this->invoice($dueOn, $price), '/api/clients/1/invoices');
        self::assertResponseStatusCodeSame(201);
    }

    /** @return array<string, mixed> */
    private function invoice(string $dueOn, int $price): array
    {
        return ['dueOn' => $dueOn, 'lines' => [['description' => 'Flyer', 'quantity' => 1, 'unitPrice' => $price]]];
    }
}
