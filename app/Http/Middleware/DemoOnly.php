<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DemoOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        if (config('tenth.demo_only')) {
            if ($request->isMethod('GET') && $request->is('login', 'register', 'forgot-password', 'reset-password', 'reset-password/*', 'invitation/*')) {
                return redirect('/demo');
            }

            abort_if($request->is('api/login', 'api/register', 'forgot-password', 'reset-password', 'invitation/*'), 403, 'Use a sample role on this public demo.');
        }

        return $next($request);
    }
}
