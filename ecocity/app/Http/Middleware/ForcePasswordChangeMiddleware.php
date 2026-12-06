<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ForcePasswordChangeMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->must_change_password) {
            $routeName = $request->route()?->getName();
            if (! in_array($routeName, ['profile.password', 'profile.password.update', 'logout'], true)) {
                return redirect()->route('profile.password')
                    ->with('warning', 'Необходимо сменить временный пароль перед продолжением работы.');
            }
        }

        return $next($request);
    }
}
