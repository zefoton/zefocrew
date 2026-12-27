<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class ValidateSessionUrlToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $routeToken = (string) $request->route('sessionToken', '');
        $sessionToken = (string) $request->session()->get('zf_session_token', '');
        $expiresAt = (int) $request->session()->get('zf_session_expires_at', 0);

        if (
            $routeToken === ''
            || $sessionToken === ''
            || ! hash_equals($sessionToken, $routeToken)
            || ($expiresAt > 0 && now()->timestamp >= $expiresAt)
        ) {
            if (Auth::check()) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            abort(404);
        }

        URL::defaults(['sessionToken' => $sessionToken]);
        $request->route()?->forgetParameter('sessionToken');

        return $next($request);
    }
}
