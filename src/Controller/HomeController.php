<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Attribute\Route;

final readonly class HomeController
{
    /** The React screen is built into public/app. */
    #[Route('/', methods: ['GET'])]
    public function home(): RedirectResponse
    {
        return new RedirectResponse('/app/');
    }
}
