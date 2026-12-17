<?php

namespace Asciisd\Knet\Http\Middleware;

use Asciisd\Knet\KnetTransaction;
use Asciisd\Knet\Services\KnetResponseService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyKnetResponseSignature
{
    /**
     * Handle an incoming request.
     *
     * @param Request $request
     * @param Closure(Request): Response $next
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        logger()->info($request->getMethod().' | VerifyKnetResponseSignature | Knet Response Signature Verification Middleware', [
            'content' => $request->getContent(),
        ]);

        $error = KnetResponseService::parseErrorCallback($request);

        if ($error && $this->isKnownTransaction($error['trackid'])) {
            return $this->redirectToErrorPage($error);
        }

        $payloadArray = KnetResponseService::decryptAndParse($request);

        if (! $this->isValidResponse($payloadArray)) {
            logger()->error($request->getMethod().' | VerifyKnetResponseSignature | Knet Response Signature Verification Failed', $payloadArray);
            abort(403, 'Knet Response Signature Verification Failed');
        }

        return $next($request);
    }

    /**
     * Validate the response signature.
     *
     * @param array $payloadArray
     * @return bool
     */
    private function isValidResponse(array $payloadArray): bool
    {
        return isset($payloadArray['trackid']) && KnetTransaction::findByTrackId($payloadArray['trackid']) !== null;
    }

    private function isKnownTransaction(string $trackId): bool
    {
        return KnetTransaction::where('trackid', $trackId)->exists();
    }

    /**
     * KNET expects a plain REDIRECT= body that tells it where to send the customer.
     *
     * @param  array<string, string>  $error
     */
    private function redirectToErrorPage(array $error): Response
    {
        logger()->warning('VerifyKnetResponseSignature | KNET reported a payment error', [
            'track_id' => $error['trackid'],
            'error' => $error['Error'],
            'error_text' => $error['ErrorText'] ?? null,
        ]);

        unset($error['trackid']);

        return response('REDIRECT='.route('knet.error').'?'.http_build_query($error));
    }
}
