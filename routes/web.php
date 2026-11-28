<?php

use App\Domain\Loyalty;
use App\Http\Controllers\ProgramController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\WorkspaceController;
use App\Models\Business;
use App\Services\Entitlements;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Middleware;

Route::prefix('api')->group(function () {
    Route::post('register', [SessionController::class, 'register'])->middleware('throttle:6,1');
    Route::post('login', [SessionController::class, 'login'])->middleware('throttle:6,1');
    Route::post('demo', [SessionController::class, 'demo'])->middleware('throttle:10,1');
    Route::get('plans', [WorkspaceController::class, 'plans']);
    Route::get('join/{publicId}', [ProgramController::class, 'info'])->middleware('throttle:60,1');
    Route::middleware('auth')->group(function () {
        Route::post('logout', [SessionController::class, 'logout']);
        Route::get('state', [WorkspaceController::class, 'state']);
        Route::patch('business', [ShopController::class, 'save']);
        Route::post('programs', [ProgramController::class, 'save']);
        Route::patch('programs/{id}', [ProgramController::class, 'save'])->whereNumber('id');
        Route::post('branches', [ProgramController::class, 'branch']);
        Route::patch('branches/{id}', [ProgramController::class, 'branch'])->whereNumber('id');
        Route::get('customers/export', [WorkspaceController::class, 'customerExport']);
        Route::get('account/export', [WorkspaceController::class, 'selfExport']);
        Route::get('analytics/export', [WorkspaceController::class, 'analyticsExport']);
        Route::post('enroll/{publicId}', fn (Request $r, Loyalty $loyalty, string $publicId) => ['ok' => true, 'membership' => $loyalty->join($r->user(), $publicId)])->middleware('throttle:15,1');
        Route::post('lookup', [WorkspaceController::class, 'lookup'])->middleware('throttle:40,1');
        Route::post('award', [WorkspaceController::class, 'award'])->middleware('throttle:60,1');
        Route::post('adjust', [WorkspaceController::class, 'award'])->middleware('throttle:30,1');
        Route::post('transactions/{id}/reverse', [WorkspaceController::class, 'reverse'])->whereNumber('id');
        Route::post('rewards/{id}/token', fn (Request $r, Loyalty $loyalty, int $id) => $loyalty->token($r->user(), $id))->whereNumber('id')->middleware('throttle:20,1');
        Route::post('rewards/verify', [WorkspaceController::class, 'verifyReward'])->middleware('throttle:30,1');
        Route::post('redeem', [WorkspaceController::class, 'redeem'])->middleware('throttle:30,1');
        Route::post('notifications/read', function (Request $r) {
            $r->user()->unreadNotifications()->update(['read_at' => now()]);

            return ['ok' => true];
        });
    });
});
require __DIR__.'/platform.php';
require __DIR__.'/catalog.php';

Route::get('/{path?}', function (Request $request) {
    $user = $request->user();
    $settings = Entitlements::settings();
    $public = array_intersect_key($settings, array_flip(['app_name', 'platform_name', 'logo_url', 'favicon_url', 'contact_email', 'support_email', 'footer_text', 'default_language', 'default_currency', 'support_info', 'brand_color']));

    return Inertia::render('Tenth', ['user' => $user, 'business' => $user?->business_id ? Business::find($user->business_id) : null, 'demo' => (bool) config('tenth.demo'), 'platform' => $public]);
})->where('path', '(?:features|how-it-works|use-cases|pricing|faq|contact|privacy|terms|login|register|demo|dashboard|onboarding|analytics|notifications|transactions|scanner|wallet|rewards|branches|customers|programs(?:/(?:new|\d+(?:/edit)?))?|join/[a-fA-F0-9-]+)')->middleware(Middleware::class);
