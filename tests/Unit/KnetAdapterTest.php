<?php

namespace Asciisd\Knet\Tests\Unit;

use Asciisd\Knet\Cashier\KnetAdapter;
use Asciisd\Knet\KnetTransaction;
use Asciisd\Knet\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class KnetAdapterTest extends TestCase
{
    /**
     * 19.99 * 100 is 1998.9999999999998 in floating point.
     */
    public static function amounts(): array
    {
        return [
            'whole amount' => ['100.000', 10000],
            'amount with a floating point error' => ['19.990', 1999],
            'third decimal is rounded down, so it stays refundable' => ['1.255', 125],
            'third decimal of nine is not rounded up' => ['1.259', 125],
        ];
    }

    #[DataProvider('amounts')]
    public function test_transaction_amount_is_converted_to_minor_units(string $amt, int $expected): void
    {
        $transaction = (new KnetTransaction)->forceFill(['trackid' => 'T1', 'amt' => $amt, 'result' => 'CAPTURED']);

        $this->assertSame($expected, (new KnetAdapter)->fromProviderResponse($transaction)->amount);
    }

    #[DataProvider('amounts')]
    public function test_inquiry_amount_is_converted_to_minor_units(string $amt, int $expected): void
    {
        $result = (new KnetAdapter)->fromProviderPayload('T1', ['result' => 'CAPTURED', 'amt' => $amt]);

        $this->assertSame($expected, $result->amount);
    }

    #[DataProvider('amounts')]
    public function test_webhook_amount_is_converted_to_minor_units(string $amt, int $expected): void
    {
        $update = (new KnetAdapter)->fromWebhook(['result' => 'CAPTURED', 'amt' => $amt]);

        $this->assertEquals($expected, $update->amount);
    }

    public function test_webhook_without_an_amount_stays_null(): void
    {
        $this->assertNull((new KnetAdapter)->fromWebhook(['result' => 'CAPTURED'])->amount);
    }
}
