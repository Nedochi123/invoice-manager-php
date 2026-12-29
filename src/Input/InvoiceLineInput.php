<?php

declare(strict_types=1);

namespace App\Input;

use Symfony\Component\Validator\Constraints as Assert;

/** One invoice line as sent by the browser. The unit price is in kobo. */
final readonly class InvoiceLineInput
{
    public function __construct(
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Length(max: 200)]
        public string $description,
        #[Assert\Range(min: 1, max: 100_000)]
        public int $quantity,
        #[Assert\Range(min: 0, max: 1_000_000_000_00)]
        public int $unitPrice,
    ) {
    }
}
