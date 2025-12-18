<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ContentSecurityPolicy
{
    /**
     * Handle an incoming request.
     * Attach a CSP header that allows Midtrans Snap and required eval/inline.
     */
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        // If CSP already set by server/CDN, keep it
        if ($response->headers->has('Content-Security-Policy')) {
            return $response;
        }

        $csp = "default-src 'self'; "
             . "script-src 'self' https://app.sandbox.midtrans.com https://*.midtrans.com https://snap-redirection-app.sandbox.midtrans.com; "
             . "frame-src 'self' https://app.sandbox.midtrans.com https://*.midtrans.com https://snap-redirection-app.sandbox.midtrans.com; "
             . "connect-src 'self' https://api.sandbox.midtrans.com https://*.midtrans.com https://deploy-ecommerceapp-be.rfqm.xyz; "
             . "img-src 'self' data: https://*.midtrans.com; "
             . "style-src 'self' 'unsafe-inline'";

        $response->headers->set('Content-Security-Policy', $csp);
        return $response;
    }
}
