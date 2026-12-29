<?php

declare(strict_types=1);

namespace App\Tests\Billing;

use App\Account\User;
use App\Billing\Client;
use App\Billing\Invoice;
use App\Billing\InvoiceLine;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

/** What a client still owes. */
final class AmountOwedTest extends TestCase
{
    public function testWithNoPaymentsTheWholeTotalIsOwed(): void
    {
        self::assertSame(250_000_00, $this->invoice()->amountOwed());
    }

    public function testAPartPaymentLowersWhatIsOwed(): void
    {
        $invoice = $this->invoice();
        $invoice->recordPayment(100_000_00, new DateTimeImmutable());

        self::assertSame(150_000_00, $invoice->amountOwed());
    }

    public function testAFullyPaidInvoiceOwesNothing(): void
    {
        $invoice = $this->invoice();
        $invoice->recordPayment(250_000_00, new DateTimeImmutable());

        self::assertSame(0, $invoice->amountOwed());
    }

    private function invoice(): Invoice
    {
        $invoice = new Invoice(new Client(new User('me@example.com'), 'Ada Stores', 'ada@example.com'), new DateTimeImmutable('2027-01-15'));
        $invoice->addLine(new InvoiceLine('Website design', 1, 250_000_00));
        $invoice->send(new DateTimeImmutable());

        return $invoice;
    }
}
