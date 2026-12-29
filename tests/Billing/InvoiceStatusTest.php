<?php

declare(strict_types=1);

namespace App\Tests\Billing;

use App\Account\User;
use App\Billing\Client;
use App\Billing\Invoice;
use App\Billing\InvoiceLine;
use App\Billing\InvoiceStatus;
use App\Billing\NotAllowed;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

/** The invoice is for ₦500 and due on 15 January 2027. */
final class InvoiceStatusTest extends TestCase
{
    private Invoice $invoice;
    private DateTimeImmutable $dueDay;
    private DateTimeImmutable $dayAfter;

    protected function setUp(): void
    {
        $this->dueDay = new DateTimeImmutable('2027-01-15 23:59');
        $this->dayAfter = new DateTimeImmutable('2027-01-16 00:00');
        $this->invoice = new Invoice(new Client(new User('me@example.com'), 'Ada Stores', 'ada@example.com'), new DateTimeImmutable('2027-01-15'));
        $this->invoice->addLine(new InvoiceLine('Flyer', 1, 500_00));
    }

    public function testANewInvoiceIsADraftEvenAfterItsDueDate(): void
    {
        self::assertSame(InvoiceStatus::Draft, $this->invoice->status($this->dayAfter));
    }

    public function testASentInvoiceIsOverdueOnlyAfterItsDueDate(): void
    {
        $this->invoice->send($this->dueDay);

        self::assertSame(InvoiceStatus::Sent, $this->invoice->status($this->dueDay));
        self::assertSame(InvoiceStatus::Overdue, $this->invoice->status($this->dayAfter));
    }

    public function testAPartPaidInvoiceCanStillBecomeOverdue(): void
    {
        $this->invoice->send($this->dueDay);
        $this->invoice->recordPayment(100_00, $this->dueDay);

        self::assertSame(InvoiceStatus::PartPaid, $this->invoice->status($this->dueDay));
        self::assertSame(InvoiceStatus::Overdue, $this->invoice->status($this->dayAfter));
    }

    public function testAPaidInvoiceIsNeverOverdue(): void
    {
        $this->invoice->send($this->dueDay);
        $this->invoice->recordPayment(500_00, $this->dueDay);

        self::assertSame(InvoiceStatus::Paid, $this->invoice->status($this->dayAfter));
    }

    public function testACancelledInvoiceStaysCancelledAndOwesNothing(): void
    {
        $this->invoice->send($this->dueDay);
        $this->invoice->cancel($this->dueDay);

        self::assertSame(InvoiceStatus::Cancelled, $this->invoice->status($this->dayAfter));
        self::assertSame(0, $this->invoice->amountOwed());
    }

    public function testADraftCanBeRewritten(): void
    {
        $this->invoice->rewrite(new DateTimeImmutable('2027-02-01'), [new InvoiceLine('Poster', 2, 300_00)]);

        self::assertSame(600_00, $this->invoice->total());
        self::assertSame('2027-02-01', $this->invoice->dueOn->format('Y-m-d'));
    }

    public function testASentInvoiceCannotBeRewritten(): void
    {
        $this->invoice->send($this->dueDay);

        $this->expectException(NotAllowed::class);
        $this->invoice->rewrite($this->dueDay, [new InvoiceLine('Poster', 2, 300_00)]);
    }

    public function testAnInvoiceIsSentOnlyOnce(): void
    {
        $this->invoice->send($this->dueDay);

        $this->expectException(NotAllowed::class);
        $this->invoice->send($this->dueDay);
    }

    public function testADraftCannotBePaid(): void
    {
        $this->expectException(NotAllowed::class);
        $this->invoice->recordPayment(100_00, $this->dueDay);
    }

    public function testACancelledInvoiceCannotBePaidOrSent(): void
    {
        $this->invoice->cancel($this->dueDay);

        try {
            $this->invoice->send($this->dueDay);
            self::fail('A cancelled invoice should not be sent.');
        } catch (NotAllowed) {
        }

        $this->expectException(NotAllowed::class);
        $this->invoice->recordPayment(100_00, $this->dueDay);
    }

    public function testAnInvoiceWithAPaymentCannotBeCancelled(): void
    {
        $this->invoice->send($this->dueDay);
        $this->invoice->recordPayment(100_00, $this->dueDay);

        $this->expectException(NotAllowed::class);
        $this->invoice->cancel($this->dueDay);
    }
}
