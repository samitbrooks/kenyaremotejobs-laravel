<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnforceCanonicalHost
{
    private const HOST = 'kenyaremotejobs.com';

    /** @param Closure(Request): (Response) $next */
    public function handle(Request $request, Closure $next): Response
    {
        $host = $request->getHost();
        $canonicalHost = self::HOST;

        if (in_array($host, [$canonicalHost, "www.{$canonicalHost}"], true)
            && ($host !== $canonicalHost || ! $request->isSecure())) {
            return redirect()->away("https://{$canonicalHost}".$request->getRequestUri(), $request->isMethodSafe() ? 301 : 308);
        }

        return $next($request);
    }
}
