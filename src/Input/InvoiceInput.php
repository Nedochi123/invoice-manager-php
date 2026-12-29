<?php

declare(strict_types=1);

namespace App\Input;

use App\Billing\Client;
use App\Billing\Invoice;
use App\Billing\InvoiceLine;
use DateTimeImmutable;
use Symfony\Component\Validator\Constraints as Assert;

/** An invoice as sent by the browser, checked before the rest of the app sees it. */
final readonly class InvoiceInput
{
    /** @param list<InvoiceLineInput> $lines */
    public function __construct(
        #[Assert\Count(min: 1, max: 100)]
        #[Assert\Valid]
        public array $lines,
        #[Assert\NotBlank]
        #[Assert\Date]
        public string $dueOn,
    ) {
    }

    public function toInvoiceFor(Client $client): Invoice
    {
        $invoice = new Invoice($client, $this->dueDate());
        foreach ($this->toLines() as $line) {
            $invoice->addLine($line);
        }

        return $invoice;
    }

    public function dueDate(): DateTimeImmutable
    {
        return new DateTimeImmutable($this->dueOn);
    }

    /** @return list<InvoiceLine> */
    public function toLines(): array
    {
        return array_map(
            static fn (InvoiceLineInput $line) => new InvoiceLine($line->description, $line->quantity, $line->unitPrice),
            $this->lines,
        );
    }
}
