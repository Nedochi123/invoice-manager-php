<?php

declare(strict_types=1);

namespace App\Billing;

use App\Account\User;
use App\Repository\ClientRepository;
use Doctrine\ORM\Mapping as ORM;

/** Someone we send invoices to. */
#[ORM\Entity(repositoryClass: ClientRepository::class)]
final class Client
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    public function __construct(
        #[ORM\ManyToOne]
        #[ORM\JoinColumn(nullable: false)]
        public readonly User $owner,
        #[ORM\Column(length: 120)]
        private(set) string $name,
        #[ORM\Column(length: 180)]
        private(set) string $email,
        #[ORM\Column(length: 40, nullable: true)]
        private(set) ?string $phone = null,
    ) {
    }

    public function id(): ?int
    {
        return $this->id;
    }
}
