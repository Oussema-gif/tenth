<?php

namespace App\Http\Middleware;

use App\Models\Business;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ActiveSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && (! $user->active || ($user->demo_group && ! config('tenth.demo')) || ($user->business_id && ! Business::whereKey($user->business_id)->where('status', 'active')->exists()))) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            abort(403, 'Access to this account is suspended.');
        }

        return $next($request);
    }
}
