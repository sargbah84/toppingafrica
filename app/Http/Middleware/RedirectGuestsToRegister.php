<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Like `auth`, but sends guests to sign-up instead of login, for pages most
 * visitors reach before they have an account (creator profile, contributor
 * application). Registration, login and Google sign-in all honour the
 * intended URL, so the visitor lands back on the page afterwards.
 */
class RedirectGuestsToRegister
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()) {
            return redirect()->guest(route('register'));
        }

        return $next($request);
    }
}
