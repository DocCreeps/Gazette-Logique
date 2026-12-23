<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adds baseline HTTP security headers to every web response.
 *
 * The baseline CSP directives are always enforced. The full policy (default-src / script-src / connect-src ...) follows
 * config('gazette.csp_mode'): "enforce" (default), "report-only" or "off". A local Vite HMR server is added to the
 * script and style allowlists only when its hot-file URL points to a loopback address. script-src is 'self' only:
 * Livewire runs in its CSP-safe mode (config/livewire.php, which makes Alpine use its CSP build) and the views contain
 * no inline script, so neither 'unsafe-eval' nor 'unsafe-inline' is needed. Alpine expressions in templates must stay
 * within what that build can parse (no `?.`, `Math`, `String`, arrow functions, template literals or statements); the
 * Pest test AlpineCspCompatibilityTest guards this. style-src keeps 'unsafe-inline' for Livewire's injected styles.
 */
final class SecurityHeaders
{
    private const string BASELINE_CSP = "base-uri 'self'; object-src 'none'; form-action 'self'; frame-ancestors 'self'";

    private const string FULL_CSP = "default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self' data:; connect-src 'self' ws: wss:; ".self::BASELINE_CSP;

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $mode = (string) config('gazette.csp_mode', 'enforce');
        $fullCsp = $this->fullCsp();

        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=(), usb=()',
            'Cross-Origin-Opener-Policy' => 'same-origin',
            'Content-Security-Policy' => $mode === 'enforce' ? $fullCsp : self::BASELINE_CSP,
        ];

        if ($mode === 'report-only') {
            $headers['Content-Security-Policy-Report-Only'] = $fullCsp;
        }

        if ($request->isSecure()) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains';
        }

        foreach ($headers as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        return $response;
    }

    private function fullCsp(): string
    {
        $policy = (string) preg_replace('/connect-src[^;]*/', 'connect-src '.$this->connectSources(), self::FULL_CSP, 1);

        $origin = $this->localViteOrigin();
        if ($origin === null) {
            return $policy;
        }

        return str_replace(
            ["script-src 'self'", "style-src 'self'"],
            ["script-src 'self' {$origin}", "style-src 'self' {$origin}"],
            $policy,
        );
    }

    /**
     * connect-src: local development needs ws:/wss: (Vite HMR, Reverb on a local port). Elsewhere only the application
     * itself and the origins listed in gazette.csp_connect_origins may be contacted, so injected script cannot open
     * sockets to arbitrary hosts. Entries that are not a plain http(s)/ws(s) origin are dropped (no directive injection).
     */
    private function connectSources(): string
    {
        if (app()->environment('local')) {
            return "'self' ws: wss:";
        }

        $configured = preg_split('/[\s,]+/', (string) config('gazette.csp_connect_origins'), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $origins = array_filter(
            $configured,
            static fn (string $origin): bool => preg_match('#^(?:wss?|https?)://(?:\*\.)?[a-z0-9-]+(?:\.[a-z0-9-]+)*(?::\d{1,5})?$#i', $origin) === 1,
        );

        return implode(' ', ["'self'", ...array_values(array_unique($origins))]);
    }

    private function localViteOrigin(): ?string
    {
        if (! app()->environment('local')) {
            return null;
        }

        $hotFile = (string) config('gazette.vite_hot_file', public_path('hot'));
        if (! is_file($hotFile) || ! is_readable($hotFile)) {
            return null;
        }

        $hotUrl = file_get_contents($hotFile);
        $parts = $hotUrl === false ? false : parse_url(trim($hotUrl));
        if (! is_array($parts) || ! in_array($parts['scheme'] ?? null, ['http', 'https'], true)) {
            return null;
        }

        $host = trim((string) ($parts['host'] ?? ''), '[]');
        $port = $parts['port'] ?? null;
        if (! in_array($host, ['localhost', '127.0.0.1'], true)
            || ! is_int($port)
            || $port < 1) {
            return null;
        }

        return $parts['scheme'].'://'.$host.':'.$port;
    }
}
