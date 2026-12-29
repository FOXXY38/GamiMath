<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureProfileComplete
{
    public function handle(Request $request, Closure $next): Response
    {
        return $request->user()->hasCompleteProfile()
            ? $next($request)
            : redirect()->route('murid.profile.edit');
    }
}
