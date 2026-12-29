<?php

declare(strict_types=1);

namespace App\Tests\Billing;

use App\Account\User;
use App\Billing\Client;
use App\Billing\Invoice;
use App\Billing\InvoiceLine;
use App\Billing\PaymentTooLarge;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class InvoiceTest extends TestCase
{
    public function testANewInvoiceTotalsZero(): void
    {
        self::assertSame(0, (new Invoice(new Client(new User('me@example.com'), 'Ada Stores', 'ada@example.com'), new DateTimeImmutable('2027-01-15')))->total());
    }

    public function testItsTotalAddsUpEveryLine(): void
    {
        $invoice = new Invoice(new Client(new User('me@example.com'), 'Ada Stores', 'ada@example.com'), new DateTimeImmutable('2027-01-15'));
        $invoice->addLine(new InvoiceLine('Website design', 1, 250_000_00));
        $invoice->addLine(new InvoiceLine('Hosting, per month', 12, 5_000_50));

        self::assertSame(310_006_00, $invoice->total());
    }

    public function testItAddsUpPayments(): void
    {
        $invoice = $this->invoiceFor(250_000_00);
        $invoice->recordPayment(100_000_00, new DateTimeImmutable());
        $invoice->recordPayment(50_000_00, new DateTimeImmutable());

        self::assertSame(150_000_00, $invoice->amountPaid());
    }

    public function testItRefusesAPaymentOfZero(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->invoiceFor(250_000_00)->recordPayment(0, new DateTimeImmutable());
    }

    public function testItRefusesAPaymentAboveWhatIsOwedAndKeepsTheOldBalance(): void
    {
        $invoice = $this->invoiceFor(250_000_00);
        $invoice->recordPayment(200_000_00, new DateTimeImmutable());

        try {
            $invoice->recordPayment(50_000_01, new DateTimeImmutable());
            self::fail('The payment should have been refused.');
        } catch (PaymentTooLarge) {
            self::assertSame(50_000_00, $invoice->amountOwed());
        }
    }

    private function invoiceFor(int $amount): Invoice
    {
        $invoice = new Invoice(new Client(new User('me@example.com'), 'Ada Stores', 'ada@example.com'), new DateTimeImmutable('2027-01-15'));
        $invoice->addLine(new InvoiceLine('Website design', 1, $amount));
        $invoice->send(new DateTimeImmutable());

        return $invoice;
    }
}
