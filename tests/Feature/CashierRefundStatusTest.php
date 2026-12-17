<?php

namespace Asciisd\Knet\Tests\Feature;

use Asciisd\CashierCore\CashierCoreServiceProvider;
use Asciisd\CashierCore\Enums\RefundStatus;
use Asciisd\CashierCore\Events\RefundFailed;
use Asciisd\CashierCore\Events\RefundSucceeded;
use Asciisd\CashierCore\Models\Refund;
use Asciisd\CashierCore\Services\PaymentService;
use Asciisd\Knet\KnetTransaction;
use Asciisd\Knet\Tests\Mocks\CashierTestUser;
use Asciisd\Knet\Tests\Mocks\KnetApiMock;
use Asciisd\Knet\Tests\TestCase;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * KNET's manual: a refund succeeded only if the result is CAPTURED, any other value is a failure.
 */
class CashierRefundStatusTest extends TestCase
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

    public function test_refund_approved_by_knet_is_recorded_as_succeeded(): void
    {
        $charge = $this->capturedCharge();
        KnetApiMock::fakeRefundSuccess(['trackid' => $charge->trackid]);
        Event::fake([RefundSucceeded::class, RefundFailed::class]);

        $result = app(PaymentService::class)->processRefund($charge->trackid);

        $this->assertTrue($result->isSuccessful());
        $this->assertSame(RefundStatus::Succeeded, $result->status);
        $this->assertSame(RefundStatus::Succeeded, Refund::sole()->status);
        Event::assertDispatched(RefundSucceeded::class);
        Event::assertNotDispatched(RefundFailed::class);
    }

    public static function otherResults(): array
    {
        return [
            'declined' => ['NOT CAPTURED'],
            'timed out' => ['HOST TIMEOUT'],
            'inquiry-only success value' => ['SUCCESS'],
        ];
    }

    #[DataProvider('otherResults')]
    public function test_any_other_result_is_recorded_as_failed(string $knetResult): void
    {
        $charge = $this->capturedCharge();
        KnetApiMock::fakeRefundSuccess(['trackid' => $charge->trackid, 'result' => $knetResult]);

        $this->assertRefundFails($charge);
    }

    public function test_knet_error_is_recorded_as_failed(): void
    {
        $charge = $this->capturedCharge();
        KnetApiMock::fakeRefundError();

        $this->assertRefundFails($charge);
    }

    private function assertRefundFails(KnetTransaction $charge): void
    {
        Event::fake([RefundSucceeded::class, RefundFailed::class]);

        $result = app(PaymentService::class)->processRefund($charge->trackid);

        $this->assertFalse($result->isSuccessful());
        $this->assertSame(RefundStatus::Failed, Refund::sole()->status);
        $this->assertFalse((bool) $charge->fresh()->refunded);
        Event::assertDispatched(RefundFailed::class);
        Event::assertNotDispatched(RefundSucceeded::class);
    }

    private function capturedCharge(): KnetTransaction
    {
        $user = CashierTestUser::create(['id' => 7, 'name' => 'Test User', 'email' => 'test@example.com']);

        $result = app(PaymentService::class)->processPayment(
            customer: $user,
            paymentData: ['amount' => 10000, 'currency' => 'KWD'],
            connection: 'knet',
        );

        $charge = KnetTransaction::where('trackid', $result->transactionId)->sole();
        $charge->update(['result' => 'CAPTURED', 'paid' => true]);

        return $charge;
    }
}
