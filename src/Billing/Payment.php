<?php

declare(strict_types=1);

namespace App\Billing;

use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

/** Money received towards an invoice, in kobo. Made by Invoice::recordPayment(), which checks the amount first. */
#[ORM\Entity]
final class Payment
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    public function __construct(
        #[ORM\ManyToOne(inversedBy: 'payments')]
        #[ORM\JoinColumn(nullable: false)]
        private readonly Invoice $invoice,
        #[ORM\Column(type: 'bigint')]
        public readonly int $amount,
        #[ORM\Column]
        public readonly DateTimeImmutable $paidAt,
    ) {
    }
}
