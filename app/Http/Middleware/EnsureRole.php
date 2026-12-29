<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();

        if ($user->role !== Role::from($role)) {
            return redirect()->route($user->role->homeRoute())
                ->with('ralat', 'Halaman itu bukan untuk akaun anda.');
        }

        return $next($request);
    }
}
