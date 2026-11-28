<?php

namespace App\Domain;

use App\Models\Business;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class Tenant
{
    public static function business(User $user, string $ability = 'operate'): Business
    {
        abort_unless($user->business_id, 403);
        $business = Business::findOrFail($user->business_id);
        Gate::forUser($user)->authorize($ability, $business);

        return $business;
    }

    public static function branch(User $user, int $id): void
    {
        abort_unless(DB::table('branches')->where('id', $id)->where('business_id', $user->business_id)->where('active', true)->exists(), 422, 'Select an active branch in your business.');
        abort_if(in_array($user->role, ['staff', 'manager']) && $user->branch_id && $user->branch_id !== $id, 403);
    }

    public static function audit(?int $business, ?int $actor, string $action, array $details = []): void
    {
        DB::table('audit_logs')->insert(['business_id' => $business, 'user_id' => $actor, 'action' => $action, 'details' => json_encode($details, JSON_THROW_ON_ERROR), 'created_at' => now()]);
    }
}
