<?php

declare(strict_types=1);

namespace App\Billing;

use Doctrine\ORM\Mapping as ORM;
use InvalidArgumentException;

/** One row on an invoice, such as "Website design, 1 x ₦250,000". Prices are in kobo. */
#[ORM\Entity]
final class InvoiceLine
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'lines')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Invoice $invoice = null;

    public function __construct(
        #[ORM\Column(length: 200)]
        public readonly string $description,
        #[ORM\Column]
        public readonly int $quantity,
        #[ORM\Column(type: 'bigint')]
        public readonly int $unitPrice,
    ) {
        if (trim($description) === '') {
            throw new InvalidArgumentException('A line needs a description.');
        }
        if ($quantity < 1) {
            throw new InvalidArgumentException('The quantity must be at least 1.');
        }
        if ($unitPrice < 0) {
            throw new InvalidArgumentException('The price cannot be negative.');
        }
    }

    /** Called by Invoice::addLine(), so the line knows which invoice it is on. */
    public function putOn(Invoice $invoice): void
    {
        $this->invoice = $invoice;
    }

    public function total(): int
    {
        return $this->quantity * $this->unitPrice;
    }

    /** @param iterable<InvoiceLine> $lines */
    public static function totalOf(iterable $lines): int
    {
        $total = 0;
        foreach ($lines as $line) {
            $total += $line->total();
        }

        return $total;
    }
}
