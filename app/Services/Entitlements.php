<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Entitlements
{
    public static function settings(): array
    {
        return DB::table('platform_settings')->pluck('value', 'key')->all();
    }

    public static function plan(int $businessId): object
    {
        $id = DB::table('subscriptions')->where('business_id', $businessId)->value('plan_id');
        $q = DB::table('subscription_plans');

        return $id === null ? $q->where('slug', 'free')->firstOrFail() : $q->where('id', $id)->firstOrFail();
    }

    public static function usage(int $businessId): array
    {
        return [
            'customers' => DB::table('memberships')->where('business_id', $businessId)->distinct()->count('user_id'),
            'programs' => DB::table('programs')->where('business_id', $businessId)->count(),
            'branches' => DB::table('branches')->where('business_id', $businessId)->count(),
        ];
    }

    public static function assertOperational(int $businessId): void
    {
        $business = DB::table('businesses')->where('id', $businessId)->lockForUpdate()->firstOrFail();
        abort_if($business->status !== 'active', 403, 'This business is suspended.');
        if ($business->demo_group || DB::table('platform_settings')->where('key', 'subscriptions_enabled')->value('value') === '0') {
            return;
        }
        $subscription = DB::table('subscriptions')->where('business_id', $businessId)->first();
        if (! $subscription) {
            return;
        }
        $overdue = $subscription->renews_at && now()->startOfDay()->greaterThan(
            Carbon::parse($subscription->renews_at)->addDays($subscription->grace_days)->endOfDay()
        );
        abort_if($subscription->status === 'cancelled' || $overdue, 403, 'Contact the operator to renew the business subscription.');
    }

    /** The caller holds this transaction through the resource insert. */
    public static function assertCanAdd(int $businessId, string $resource): void
    {
        $columns = ['customers' => 'customer_limit', 'programs' => 'program_limit', 'branches' => 'branch_limit'];
        if (! isset($columns[$resource]) || DB::transactionLevel() === 0) {
            throw new \LogicException('Quota checks require a supported resource and a surrounding transaction.');
        }
        self::assertOperational($businessId);
        if (DB::table('businesses')->where('id', $businessId)->value('demo_group') ||
            DB::table('platform_settings')->where('key', 'subscriptions_enabled')->value('value') === '0') {
            return;
        }
        $limit = self::plan($businessId)->{$columns[$resource]};
        if ($limit !== null && self::usage($businessId)[$resource] >= $limit) {
            throw ValidationException::withMessages(['plan' => "The plan limit for {$resource} has been reached."]);
        }
    }
}
