<?php

namespace App\Http\Middleware;

use App\Services\Entitlements;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class PlatformPreferences
{
    public function handle(Request $request, Closure $next): Response
    {
        $u = $request->user();
        if ($u && in_array($u->role, ['owner', 'admin'], true) && ! $request->is('two-factor/challenge', 'api/logout') &&
            $request->session()->get('factor_user') !== $u->id &&
            DB::table('account_factors')->where('user_id', $u->id)->exists()) {
            return $request->expectsJson() ? response()->json(['message' => 'Authenticator verification is required.', 'redirect' => '/two-factor/challenge'], 403) : redirect('/two-factor/challenge');
        }
        $settings = Entitlements::settings();
        app()->setLocale($request->user()?->preferences['language'] ?? $settings['default_language'] ?? 'en');
        config(['tenth.favicon' => $settings['favicon_url'] ?? '/favicon.svg', 'app.name' => $settings['app_name'] ?? config('app.name')]);
        if (($settings['maintenance'] ?? '0') === '1' && $request->user()?->role !== 'admin' && ! $request->is('login', 'api/login', 'api/logout', 'forgot-password', 'reset-password*')) {
            abort(503, 'The platform is undergoing maintenance.');
        }
        $response = $next($request);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'same-origin');
        $response->headers->set('Permissions-Policy', 'camera=(self), microphone=(), geolocation=()');
        if (! app()->environment('local')) {
            $response->headers->set('Content-Security-Policy', "default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; font-src 'self' data:; connect-src 'self'; worker-src 'self' blob:; frame-ancestors 'none'; form-action 'self'; base-uri 'self'; object-src 'none'");
        }
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
