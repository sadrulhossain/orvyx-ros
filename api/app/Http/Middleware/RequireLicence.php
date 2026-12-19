<?php

namespace App\Http\Middleware;

use App\Support\Licence;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** A module that is not licensed does not exist: `licence:production` on a group, or by the address (config/licence.php). */
class RequireLicence
{
    public function handle(Request $request, Closure $next, ?string $module = null): Response
    {
        foreach ($module === null ? (array) config('licence.paths') : [$module => null] as $name => $segments) {
            if ($segments === null || array_intersect($request->segments(), (array) $segments) !== []) {
                abort_unless(Licence::has((string) $name), 404);
            }
        }

        return $next($request);
    }
}
