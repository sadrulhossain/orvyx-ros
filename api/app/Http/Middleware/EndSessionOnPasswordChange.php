<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\SessionGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs a browser session (guard "web", the login page) out once the account's password is no longer the one it
 * signed in with. Redis cannot be searched by user, so each session checks itself. Laravel's AuthenticateSession
 * reads the default guard, which here is "api".
 */
class EndSessionOnPasswordChange
{
    private const KEY = 'password_hash_web';

    public function handle(Request $request, Closure $next): Response
    {
        /** @var SessionGuard $guard */
        $guard = Auth::guard('web');
        $hash = fn (): ?string => $guard->user() === null ? null : $guard->hashPasswordForCookie((string) $guard->user()->getAuthPassword());
        $current = $hash();

        if ($current !== null && ! hash_equals((string) $request->session()->get(self::KEY, $current), $current)) {
            $guard->logoutCurrentDevice();
            $request->session()->invalidate();
        }

        $response = $next($request);

        // Also right after signing in, so the session is tied to the password from the start.
        if (($signedIn = $hash()) !== null) {
            $request->session()->put(self::KEY, $signedIn);
        }

        return $response;
    }
}
