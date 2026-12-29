<?php

declare(strict_types=1);

namespace App\Input;

use App\Account\User;
use App\Billing\Client;
use Symfony\Component\Validator\Constraints as Assert;

/** A client as sent by the browser. */
final readonly class ClientInput
{
    public function __construct(
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Length(max: 120)]
        public string $name,
        #[Assert\NotBlank]
        #[Assert\Email(mode: 'html5')]
        #[Assert\Length(max: 180)]
        public string $email,
        #[Assert\Length(max: 40)]
        public ?string $phone = null,
    ) {
    }

    public function toClientOf(User $owner): Client
    {
        return new Client($owner, trim($this->name), $this->email, $this->phone);
    }
}
