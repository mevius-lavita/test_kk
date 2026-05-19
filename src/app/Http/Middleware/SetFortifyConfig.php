<?php
// probe

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SetFortifyConfig
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(
        Request $request,
        Closure $next,
        string $guard = 'web',
        string $passwords = 'users',
        string $home = '/attendance',
        string $logoutRedirect = '/login'
    ) {
        config([
            'fortify.guard' => $guard,
            'fortify.passwords' => $passwords,
            'fortify.home' => $home,
            'fortify.redirects.logout' => $logoutRedirect,
        ]);

        return $next($request);
    }
}
