<?php

use App\Domain\Loyalty;
use App\Events\LoyaltyNotice;
use App\Models\Business;
use App\Models\EarnedReward;
use App\Models\Membership;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('tenth:expire', function (Loyalty $loyalty) {
    $count = 0;
    Membership::whereNotNull('balance_expires_at')->where('balance_expires_at', '<=', now())->where('balance', '>', 0)->chunkById(100, function ($cards) use ($loyalty, &$count) {
        foreach ($cards as $candidate) {
            DB::transaction(function () use ($candidate, $loyalty) {
                Business::lockForUpdate()->findOrFail($candidate->business_id);
                $loyalty->expire(Membership::lockForUpdate()->findOrFail($candidate->id));
            }, 3);
            $count++;
        }
    });
    $this->info("Checked {$count} due balances.");
    DB::table('reward_tokens')->where('expires_at', '<', now()->subDay())->delete();
})->purpose('Post compensating ledger entries for expired balances and clean up expired reward tokens.');

Artisan::command('tenth:prune-demo {--hours=24}', function () {
    $hours = filter_var($this->option('hours'), FILTER_VALIDATE_INT);
    if ($hours === false || $hours < 1) {
        $this->error('Specify a positive whole number of hours.');

        return 1;
    }
    $groups = DB::table('businesses')->whereNotNull('demo_group')->where('created_at', '<', now()->subHours($hours))->distinct()->pluck('demo_group');
    foreach ($groups as $group) {
        DB::transaction(function () use ($group) {
            $businesses = DB::table('businesses')->where('demo_group', $group)->lockForUpdate()->pluck('id');
            $users = DB::table('users')->where('demo_group', $group)->pluck('id');
            $cards = DB::table('memberships')->whereIn('business_id', $businesses)->pluck('id');
            $rewards = DB::table('earned_rewards')->whereIn('membership_id', $cards)->pluck('id');
            DB::table('notifications')->where('notifiable_type', User::class)->whereIn('notifiable_id', $users)->delete();
            DB::table('sessions')->whereIn('user_id', $users)->delete();
            DB::table('audit_logs')->whereIn('business_id', $businesses)->orWhereIn('user_id', $users)->delete();
            DB::table('reward_tokens')->whereIn('earned_reward_id', $rewards)->delete();
            // Self-referencing purchase rows must be removed after dependent ledger entries.
            DB::table('loyalty_transactions')->whereIn('business_id', $businesses)->whereNotNull('reference_id')->delete();
            foreach (['loyalty_transactions', 'staff_invitations', 'payments', 'subscriptions'] as $table) {
                DB::table($table)->whereIn('business_id', $businesses)->delete();
            }
            DB::table('earned_rewards')->whereIn('id', $rewards)->delete();
            foreach (['memberships', 'reward_options', 'programs'] as $table) {
                DB::table($table)->whereIn('business_id', $businesses)->delete();
            }
            DB::table('users')->whereIn('id', $users)->delete();
            DB::table('branches')->whereIn('business_id', $businesses)->delete();
            DB::table('businesses')->whereIn('id', $businesses)->delete();
        }, 3);
    }
    $this->info('Expired demo groups removed: '.$groups->count());
})->purpose('Remove isolated demonstration groups older than the selected number of hours.');
Schedule::command('tenth:expire')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('tenth:prune-demo')->daily()->withoutOverlapping();

Artisan::command('tenth:remind', function () {
    $due = EarnedReward::whereNull('redeemed_at')->whereNull('voided_at')->whereNull('reminded_at')
        ->whereBetween('expires_at', [now(), now()->addDays(2)])
        ->whereIn('membership_id', Membership::whereIn('business_id', Business::whereNull('demo_group')->where('status', 'active')->select('id'))->select('id'));
    $due->chunkById(100, function ($rewards) {
        foreach ($rewards as $reward) {
            DB::transaction(function () use ($reward) {
                $claimed = DB::table('earned_rewards')->where('id', $reward->id)
                    ->whereNull('redeemed_at')->whereNull('voided_at')->whereNull('reminded_at')
                    ->where('expires_at', '>', now())->update(['reminded_at' => now()]);
                if ($claimed) {
                    $customerId = Membership::whereKey($reward->membership_id)->value('user_id');
                    LoyaltyNotice::dispatch($customerId, 'A reward is expiring soon', $reward->name);
                }
            });
        }
    });
})->purpose('Queue a reminder for unredeemed rewards that expire within two days.');
Schedule::command('tenth:remind')->daily()->withoutOverlapping();
