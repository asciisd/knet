<?php

namespace Asciisd\Knet\Http\Middleware;

use Asciisd\Knet\Repositories\KnetTransactionRepository;
use Asciisd\Knet\Services\KnetResponseService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyKnetResponseSignature
{
    public function __construct(
        private readonly KnetResponseService $responseService,
        private readonly KnetTransactionRepository $repository,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (config('knet.debug', false)) {
            logger()->debug('VerifyKnetResponseSignature | Incoming request', [
                'ip' => $request->ip(),
            ]);
        }

        $error = $this->responseService->parseErrorCallback($request);

        if ($error && $this->isValidResponse($error)) {
            return $this->redirectToErrorPage($error);
        }

        $payloadArray = $this->responseService->decryptAndParse($request);

        if (! $this->isValidResponse($payloadArray)) {
            logger()->error('VerifyKnetResponseSignature | Signature verification failed');
            abort(403, 'Knet Response Signature Verification Failed');
        }

        $request->attributes->set('knet_payload', $payloadArray);

        return $next($request);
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

    private function isValidResponse(array $payloadArray): bool
    {
        if (! isset($payloadArray['trackid'])) {
            return false;
        }

        try {
            $this->repository->findByTrackId($payloadArray['trackid']);

            return true;
        } catch (\Exception) {
            return false;
        }
    }
}
