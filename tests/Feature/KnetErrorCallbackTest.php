<?php

namespace Asciisd\Knet\Tests\Feature;

use Asciisd\Knet\Events\KnetResponseReceived;
use Asciisd\Knet\KnetTransaction;
use Asciisd\Knet\KPayClient;
use Asciisd\Knet\Tests\TestCase;
use Illuminate\Support\Facades\Event;
use Illuminate\Testing\TestResponse;

/**
 * KNET reports some declines as a plain, unsigned body instead of trandata.
 */
class KnetErrorCallbackTest extends TestCase
{
    private const ERROR_TEXT = '!ERROR!-IPAY0100103-Transaction denied due to Risk : Maximum transaction count';

    protected function setUp(): void
    {
        parent::setUp();

        KnetTransaction::create([
            'trackid' => 'track-denied',
            'user_id' => 1,
            'amt' => '900.000',
            'result' => 'INITIATED',
        ]);
    }

    public function test_it_redirects_the_customer_to_the_error_page(): void
    {
        $response = $this->postRaw($this->errorBody());

        $response->assertOk();
        $this->assertStringStartsWith('REDIRECT='.route('knet.error').'?', $response->getContent());

        parse_str(parse_url(substr($response->getContent(), strlen('REDIRECT=')), PHP_URL_QUERY), $query);

        $this->assertSame([
            'paymentid' => '102635125000195463',
            'Error' => 'IPAY0100103',
            'ErrorText' => self::ERROR_TEXT,
        ], $query);
    }

    public function test_it_accepts_the_error_as_form_parameters(): void
    {
        parse_str($this->errorBody(), $parameters);

        $response = $this->post(route('knet.response.store'), $parameters);

        $response->assertOk();
        $this->assertStringStartsWith('REDIRECT='.route('knet.error').'?', $response->getContent());
    }

    public function test_it_never_changes_the_transaction_because_the_body_is_not_signed(): void
    {
        Event::fake([KnetResponseReceived::class]);

        $this->postRaw($this->errorBody().'&result=CAPTURED&auth=FORGED')->assertOk();

        $transaction = KnetTransaction::where('trackid', 'track-denied')->sole();
        $this->assertSame('INITIATED', $transaction->result);
        $this->assertNull($transaction->auth);
        $this->assertFalse((bool) $transaction->paid);
        Event::assertNotDispatched(KnetResponseReceived::class);
    }

    public function test_it_rejects_an_error_for_an_unknown_transaction(): void
    {
        $this->postRaw(str_replace('track-denied', 'track-unknown', $this->errorBody()))->assertForbidden();
    }

    public function test_it_rejects_an_unsigned_body_without_an_error(): void
    {
        $this->postRaw('paymentid=1&result=CAPTURED&amt=1.000&trackid=track-denied')->assertForbidden();
    }

    public function test_it_rejects_array_values(): void
    {
        $this->postRaw('Error[]=IPAY0100103&trackid[]=track-denied')->assertForbidden();
    }

    public function test_encrypted_data_takes_precedence_over_an_error_in_the_query_string(): void
    {
        config()->set('knet.resource_key', '0123456789abcdef');

        $payload = http_build_query([
            'paymentid' => '102635125000195463',
            'result' => 'CAPTURED',
            'trackid' => 'track-denied',
            'amt' => '900.000',
        ]);
        $trandata = KPayClient::encryptAES($payload, config('knet.resource_key'));
        $query = ['Error' => 'IPAY0100103', 'trackid' => 'track-denied'];

        foreach (['trandata='.$trandata, $trandata] as $body) {
            KnetTransaction::where('trackid', 'track-denied')->update(['result' => 'INITIATED']);

            $response = $this->postRaw($body, $query);

            $this->assertSame('REDIRECT='.route('knet.handle'), $response->getContent());
            $this->assertSame('CAPTURED', KnetTransaction::where('trackid', 'track-denied')->sole()->result);
        }
    }

    private function errorBody(): string
    {
        return 'paymentid=102635125000195463&Error=IPAY0100103&ErrorText='.self::ERROR_TEXT
            .'&trackid=track-denied&tranid=635127005986871&amt=900.000';
    }

    /**
     * Send the body the way KNET does: form encoded content labelled text/html.
     */
    private function postRaw(string $body, array $query = []): TestResponse
    {
        return $this->call('POST', route('knet.response.store', $query), server: ['CONTENT_TYPE' => 'text/html'], content: $body);
    }
}
