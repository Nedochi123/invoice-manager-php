<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;

final class InvoicePreviewTest extends ApiTestCase
{
    public function testItWorksOutTheTotal(): void
    {
        $this->preview(['lines' => [
            ['description' => 'Logo design', 'quantity' => 1, 'unitPrice' => 80_000_00],
            ['description' => 'Flyer', 'quantity' => 3, 'unitPrice' => 15_000_00],
        ]]);

        self::assertResponseIsSuccessful();
        self::assertSame('{"total":12500000}', $this->client->getResponse()->getContent());
    }

    /** @return array<string, array{array<string, mixed>, string}> */
    public static function badInvoices(): array
    {
        $line = ['description' => 'Flyer', 'quantity' => 1, 'unitPrice' => 100];

        return [
            'no lines' => [['lines' => []], 'lines'],
            'too many lines' => [['lines' => array_fill(0, 101, $line)], 'lines'],
            'blank description' => [['lines' => [['description' => '  '] + $line]], 'lines[0].description'],
            'zero quantity' => [['lines' => [$line, ['quantity' => 0] + $line]], 'lines[1].quantity'],
            'quantity as text' => [['lines' => [['quantity' => 'two'] + $line]], 'lines[0].quantity'],
            'price with decimals' => [['lines' => [['unitPrice' => 99.5] + $line]], 'lines[0].unitPrice'],
            'no due date' => [['dueOn' => '', 'lines' => [$line]], 'dueOn'],
            'impossible due date' => [['dueOn' => '2027-02-30', 'lines' => [$line]], 'dueOn'],
            'negative price' => [['lines' => [['unitPrice' => -1] + $line]], 'lines[0].unitPrice'],
        ];
    }

    /**
     * Symfony notes that 99.5 is not a whole number, but still builds the line once before refusing the request, and PHP warns
     * about the rounding. That line is thrown away, so only this one message is ignored.
     *
     * @param array<string, mixed> $invoice
     */
    #[DataProvider('badInvoices')]
    #[IgnoreDeprecations('Implicit conversion from float')]
    public function testItRefusesBadDataAndSaysWhichFieldIsWrong(array $invoice, string $field): void
    {
        $this->preview($invoice);

        self::assertResponseStatusCodeSame(422);
        self::assertSame([$field], array_column($this->answer()['violations'], 'propertyPath'));
    }

    /** @param array<string, mixed> $invoice */
    private function preview(array $invoice): void
    {
        $this->post($invoice + ['dueOn' => '2027-01-15'], '/api/invoices/preview');
    }
}
