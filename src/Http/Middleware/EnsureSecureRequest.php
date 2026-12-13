<?php

namespace Tymiqly\IqArtisan\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Response;

class EnsureSecureRequest
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->isProduction()
            && config('iq-artisan.security.require_https_in_production', true)
            && ! $request->isSecure()) {
            return $this->deny($request, 'HTTPS is required in production.', 403);
        }

        $allowedIps = config('iq-artisan.security.allowed_ips', []);
        if (is_array($allowedIps) && $allowedIps !== []) {
            $clientIp = $request->ip();
            if ($clientIp === null || ! IpUtils::checkIp($clientIp, $allowedIps)) {
                return $this->deny($request, 'Access denied from this IP address.', 403);
            }
        }

        if ($request->isMethod('POST')) {
            $maxBytes = max(512, (int) config('iq-artisan.security.max_request_bytes', 16384));
            $contentLength = (int) $request->header('Content-Length', '0');

            if ($contentLength > $maxBytes || strlen($request->getContent()) > $maxBytes) {
                return $this->deny($request, 'Request payload exceeds maximum allowed size.', 413);
            }

            if (! $this->hasJsonContentType($request)) {
                return $this->deny($request, 'Content-Type must be application/json.', 415);
            }

            if (! $this->isSameOrigin($request)) {
                return $this->deny($request, 'Cross-origin or untrusted origin request rejected.', 403);
            }
        } elseif ($request->headers->has('Origin') && ! $this->originMatches($request, (string) $request->header('Origin'))) {
            return $this->deny($request, 'Cross-origin request rejected.', 403);
        }

        $nonce = base64_encode(random_bytes(16));
        $request->attributes->set('iq_artisan_csp_nonce', $nonce);

        /** @var Response $response */
        $response = $next($request);

        return $this->applySecurityHeaders($response, $nonce);
    }

    private function hasJsonContentType(Request $request): bool
    {
        $contentType = strtolower((string) $request->header('Content-Type', ''));

        return str_contains($contentType, 'application/json');
    }

    private function isSameOrigin(Request $request): bool
    {
        $origin = $request->header('Origin');

        if (is_string($origin) && $origin !== '') {
            return $this->originMatches($request, $origin);
        }

        $referer = $request->header('Referer');
        if (is_string($referer) && $referer !== '') {
            return $this->originMatches($request, $referer);
        }

        return false;
    }

    private function originMatches(Request $request, string $candidateUrl): bool
    {
        $parsed = parse_url($candidateUrl);
        if (! is_array($parsed) || empty($parsed['scheme']) || empty($parsed['host'])) {
            return false;
        }

        $candidateOrigin = strtolower($parsed['scheme'].'://'.$parsed['host']);
        if (isset($parsed['port'])) {
            $candidateOrigin .= ':'.$parsed['port'];
        }

        $expectedOrigin = strtolower($request->getSchemeAndHttpHost());

        return hash_equals($expectedOrigin, $candidateOrigin);
    }

    private function applySecurityHeaders(Response $response, string $nonce): Response
    {
        $csp = implode('; ', [
            "default-src 'none'",
            "script-src 'nonce-{$nonce}'",
            "style-src 'nonce-{$nonce}'",
            "connect-src 'self'",
            "img-src 'self' data:",
            "font-src 'none'",
            "frame-ancestors 'none'",
            "base-uri 'none'",
            "form-action 'none'",
        ]);

        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('Content-Security-Policy', $csp);
        $response->headers->remove('Access-Control-Allow-Origin');

        return $response;
    }

    private function deny(Request $request, string $message, int $status): Response
    {
        $response = $request->expectsJson() || $request->isMethod('POST')
            ? response()->json(['success' => false, 'message' => $message], $status)
            : response($message, $status, ['Content-Type' => 'text/plain; charset=UTF-8']);

        return $this->applySecurityHeaders($response, base64_encode(random_bytes(16)));
    }
}

