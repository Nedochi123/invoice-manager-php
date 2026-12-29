<?php

declare(strict_types=1);

namespace App\Billing;

use DomainException;

/** Thrown when someone tries to pay more than an invoice still owes. */
final class PaymentTooLarge extends DomainException
{
}
