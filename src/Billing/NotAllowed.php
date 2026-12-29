<?php

declare(strict_types=1);

namespace App\Billing;

use DomainException;

/** Thrown when an invoice's status does not allow something, such as editing it after it was sent. */
final class NotAllowed extends DomainException
{
}
