<?php

declare(strict_types=1);

namespace DigitalTunnel\JeelPay\Http\Middleware;

use Closure;
use DigitalTunnel\JeelPay\Exceptions\InvalidWebhookSignatureException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyWebhookSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        $secret = config('jeelpay.client_secret');

        if (! is_string($secret) || $secret === '') {
            abort(500, 'JeelPay client_secret is not configured (required for webhook signature verification).');
        }

        $header = (string) config('jeelpay.webhook.signature_header', 'X-Jeel-Signature');
        $provided = $request->header($header);

        if (! is_string($provided) || $provided === '') {
            abort(400, "Missing {$header} header.");
        }

        // CRITICAL: HMAC over the RAW request body. Re-serialising the JSON
        // would change whitespace and break the signature.
        $rawBody = $request->getContent();
        $expected = base64_encode(hash_hmac('sha256', $rawBody, $secret, true));

        if (! hash_equals($expected, $provided)) {
            throw new InvalidWebhookSignatureException('Invalid JeelPay webhook signature.');
        }

        // Stash the raw body for the controller so it doesn't have to re-read it.
        $request->attributes->set('jeelpay.raw_body', $rawBody);

        return $next($request);
    }
}
