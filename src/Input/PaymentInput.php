<?php

declare(strict_types=1);

namespace App\Input;

use Symfony\Component\Validator\Constraints as Assert;

/** A payment as sent by the browser, in kobo. */
final readonly class PaymentInput
{
    public function __construct(
        #[Assert\Positive]
        public int $amount,
    ) {
    }
}
