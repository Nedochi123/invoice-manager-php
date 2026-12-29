<?php

declare(strict_types=1);

namespace App\Billing;

use App\Repository\InvoiceRepository;
use DateTimeImmutable;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use InvalidArgumentException;

/** An invoice: its lines, and the payments made towards it. All amounts are in kobo. */
#[ORM\Entity(repositoryClass: InvoiceRepository::class)]
final class Invoice
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    /** @var Collection<int, InvoiceLine> */
    #[ORM\OneToMany(targetEntity: InvoiceLine::class, mappedBy: 'invoice', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['id' => 'ASC'])]
    private Collection $lines;

    /** @var Collection<int, Payment> */
    #[ORM\OneToMany(targetEntity: Payment::class, mappedBy: 'invoice', cascade: ['persist'])]
    #[ORM\OrderBy(['id' => 'ASC'])]
    private Collection $payments;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $sentAt = null;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $cancelledAt = null;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false)]
        public readonly Client $client,
        #[ORM\Column(type: 'date_immutable')]
        private(set) DateTimeImmutable $dueOn,
    ) {
        $this->lines = new ArrayCollection();
        $this->payments = new ArrayCollection();
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function addLine(InvoiceLine $line): void
    {
        $line->putOn($this);
        $this->lines->add($line);
    }

    /** @return list<InvoiceLine> */
    public function lines(): array
    {
        return array_values($this->lines->toArray());
    }

    public function total(): int
    {
        return InvoiceLine::totalOf($this->lines);
    }

    public function status(DateTimeImmutable $today): InvoiceStatus
    {
        return match (true) {
            $this->cancelledAt !== null => InvoiceStatus::Cancelled,
            $this->sentAt === null => InvoiceStatus::Draft,
            $this->amountOwed() === 0 => InvoiceStatus::Paid,
            $this->dueOn->format('Y-m-d') < $today->format('Y-m-d') => InvoiceStatus::Overdue,
            $this->amountPaid() > 0 => InvoiceStatus::PartPaid,
            default => InvoiceStatus::Sent,
        };
    }

    /** @param list<InvoiceLine> $lines */
    public function rewrite(DateTimeImmutable $dueOn, array $lines): void
    {
        if (!$this->isDraft()) {
            throw new NotAllowed('Only a draft can be edited.');
        }

        $this->dueOn = $dueOn;
        $this->lines->clear();
        foreach ($lines as $line) {
            $this->addLine($line);
        }
    }

    public function send(DateTimeImmutable $now): void
    {
        if (!$this->isDraft()) {
            throw new NotAllowed('Only a draft can be sent.');
        }

        $this->sentAt = $now;
    }

    public function cancel(DateTimeImmutable $now): void
    {
        if ($this->cancelledAt !== null) {
            throw new NotAllowed('This invoice is already cancelled.');
        }
        if (!$this->payments->isEmpty()) {
            throw new NotAllowed('An invoice with a payment on it cannot be cancelled.');
        }

        $this->cancelledAt = $now;
    }

    public function recordPayment(int $amount, DateTimeImmutable $now): void
    {
        if ($amount < 1) {
            throw new InvalidArgumentException('A payment must be more than zero.');
        }
        if ($this->sentAt === null || $this->cancelledAt !== null) {
            throw new NotAllowed('Only a sent invoice can be paid.');
        }
        if ($amount > $this->amountOwed()) {
            throw new PaymentTooLarge('A payment cannot be more than what is owed.');
        }

        $this->payments->add(new Payment($this, $amount, $now));
    }

    /** @return list<Payment> */
    public function payments(): array
    {
        return array_values($this->payments->toArray());
    }

    public function amountPaid(): int
    {
        return array_sum(array_map(static fn (Payment $payment): int => $payment->amount, $this->payments()));
    }

    /** Nothing is owed on a cancelled invoice. */
    public function amountOwed(): int
    {
        return $this->cancelledAt === null ? $this->total() - $this->amountPaid() : 0;
    }

    private function isDraft(): bool
    {
        return $this->sentAt === null && $this->cancelledAt === null;
    }
}
