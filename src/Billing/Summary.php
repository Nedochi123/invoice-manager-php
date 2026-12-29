<?php

declare(strict_types=1);

namespace App\Billing;

use DateTimeImmutable;

/** The three amounts at the top of the screen, in kobo. Overdue money is part of what is owed. */
final readonly class Summary
{
    private function __construct(public int $owed, public int $overdue, public int $paidThisMonth)
    {
    }

    /** @param iterable<Invoice> $invoices invoices that were sent and not cancelled */
    public static function of(iterable $invoices, DateTimeImmutable $today): self
    {
        $owed = $overdue = $paidThisMonth = 0;

        foreach ($invoices as $invoice) {
            $owed += $invoice->amountOwed();
            if ($invoice->status($today) === InvoiceStatus::Overdue) {
                $overdue += $invoice->amountOwed();
            }
            foreach ($invoice->payments() as $payment) {
                if ($payment->paidAt->format('Y-m') === $today->format('Y-m')) {
                    $paidThisMonth += $payment->amount;
                }
            }
        }

        return new self($owed, $overdue, $paidThisMonth);
    }
}
