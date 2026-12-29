<?php

declare(strict_types=1);

namespace App\Billing;

/** Where an invoice stands. Worked out by Invoice::status(), never stored. */
enum InvoiceStatus: string
{
    case Draft = 'draft';
    case Sent = 'sent';
    case PartPaid = 'part-paid';
    case Paid = 'paid';
    case Overdue = 'overdue';
    case Cancelled = 'cancelled';
}
