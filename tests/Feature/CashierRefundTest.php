<?php

namespace Asciisd\Knet\Tests\Feature;

use Asciisd\CashierCore\CashierCoreServiceProvider;
use Asciisd\CashierCore\Services\PaymentService;
use Asciisd\Knet\Cashier\KnetProcessor;
use Asciisd\Knet\KnetTransaction;
use Asciisd\Knet\Tests\Mocks\CashierTestUser;
use Asciisd\Knet\Tests\Mocks\KnetApiMock;
use Asciisd\Knet\Tests\TestCase;

/**
 * Charges and refunds through cashier-core, which passes KNET amounts in minor units.
 */
class CashierRefundTest extends TestCase
{
    protected function getPackageProviders($app)
    {
        return array_merge(parent::getPackageProviders($app), [
            CashierCoreServiceProvider::class,
        ]);
    }

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('cashier-core.connections.knet', ['driver' => 'knet']);
        config()->set('cashier-core.currency.default', 'KWD');

        $core = dirname((new \ReflectionClass(PaymentService::class))->getFileName(), 3);
        $this->loadMigrationsFrom($core.'/database/migrations');
        $this->setUpUsersTable();
    }

    public function test_full_refund_returns_exactly_what_was_charged(): void
    {
        $charge = $this->capturedCharge(1999);

        $result = app(PaymentService::class)->processRefund($charge->trackid);

        $this->assertEquals(1999, $result->amount);
        $this->assertSame(19.99, $this->refundedAmount());
    }

    public function test_partial_refund_is_converted_from_minor_units(): void
    {
        $charge = $this->capturedCharge(10000);

        app(PaymentService::class)->processRefund($charge->trackid, 2500.0);

        $this->assertSame(25.0, $this->refundedAmount());
    }

    public function test_refund_without_an_amount_reports_the_charged_amount(): void
    {
        $charge = $this->capturedCharge(1999);

        $result = app(KnetProcessor::class)->refund($charge->trackid);

        $this->assertEquals(1999, $result->amount);
    }

    private function capturedCharge(int $amount): KnetTransaction
    {
        $user = CashierTestUser::create(['id' => 7, 'name' => 'Test User', 'email' => 'test@example.com']);

        $result = app(PaymentService::class)->processPayment(
            customer: $user,
            paymentData: ['amount' => $amount, 'currency' => 'KWD'],
            connection: 'knet',
        );

        $charge = KnetTransaction::where('trackid', $result->transactionId)->sole();
        $charge->update(['result' => 'CAPTURED', 'paid' => true]);

        KnetApiMock::fakeRefundSuccess(['trackid' => $charge->trackid]);

        return $charge;
    }

    private function refundedAmount(): float
    {
        return (float) KnetTransaction::where('action', 2)->sole()->amt;
    }
}
