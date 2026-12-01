<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;


class RequireFirstLoginPending
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('web')->user();

       
        if (! $user) {
            return redirect()->route('webadmin.login');
        }

        $role = strtolower((string) $user->role);

      
        if ($role === 'patient' || ! $this->owesPasswordChange($user)) {
            return redirect()->route('webadmin.login');
        }

        // Admin and staff have a screen each, so a mismatch is just a wrong URL.
        $expected = $role === 'admin' ? 'first.login' : 'staff.first.login';
        $route = $request->route();
        $routeName = $route ? $route->getName() : null;

        if ($routeName !== null && $routeName !== $expected) {
            return redirect()->route($expected);
        }

        return $next($request);
    }

    /**
     * Staff logins gate on is_first_login and patient logins on
     * must_change_credentials, but either flag can be the one left standing for a
     * staff account, so both are honoured.
     */
    private function owesPasswordChange($user): bool
    {
        return (bool) ($user->must_change_credentials ?? false)
            || (bool) ($user->is_first_login ?? false);
    }
}
