<?php

declare(strict_types=1);

namespace App\Tests\Billing;

use App\Billing\InvoiceLine;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class InvoiceLineTest extends TestCase
{
    public function testItsTotalIsQuantityTimesUnitPrice(): void
    {
        $line = new InvoiceLine('Website design', 3, 25_000_00);

        self::assertSame(75_000_00, $line->total());
    }

    /** @return array<string, array{string, int, int}> */
    public static function badLines(): array
    {
        return [
            'no description' => ['   ', 1, 100],
            'zero quantity' => ['Hosting', 0, 100],
            'negative price' => ['Hosting', 1, -100],
        ];
    }

    #[DataProvider('badLines')]
    public function testItRefusesABadLine(string $description, int $quantity, int $unitPrice): void
    {
        $this->expectException(InvalidArgumentException::class);

        new InvoiceLine($description, $quantity, $unitPrice);
    }
}
