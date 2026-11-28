<?php

namespace App\Domain;

use App\Events\LoyaltyNotice;
use App\Models\Business;
use App\Models\EarnedReward;
use App\Models\Membership;
use App\Models\Program;
use App\Models\RewardOption;
use App\Models\User;
use App\Services\Entitlements;
use Illuminate\Support\Facades\DB;

class Catalog
{
    public function exchange(User $customer, int $optionId, string $key): array
    {
        abort_unless($customer->active && $customer->role === 'customer', 403);

        return DB::transaction(function () use ($customer, $optionId, $key) {
            $candidate = RewardOption::whereIn('program_id', Membership::where('user_id', $customer->id)->select('program_id'))->findOrFail($optionId);
            $shop = Business::lockForUpdate()->findOrFail($candidate->business_id);
            Entitlements::assertOperational($shop->id);
            $option = RewardOption::findOrFail($optionId);
            $card = Membership::where('program_id', $option->program_id)->where('user_id', $customer->id)->lockForUpdate()->firstOrFail();
            $fingerprint = hash('sha256', json_encode(['exchange', $customer->id, $optionId]));
            $prior = DB::table('loyalty_transactions')->where('business_id', $shop->id)->where('idempotency_key', $key)->first();
            if ($prior) {
                abort_unless(hash_equals($prior->fingerprint, $fingerprint), 409, 'This request key belongs to a different exchange.');

                return ['ok' => true, 'reward_id' => $prior->earned_reward_id, 'replayed' => true];
            }
            $program = Program::findOrFail($option->program_id);
            abort_unless($program->type === 'points' && $program->catalog_points && Loyalty::available($program) && $option->available(), 422, 'This reward is unavailable.');
            app(Loyalty::class)->expire($card);
            abort_if($card->balance < $option->points, 422, 'Your balance is below the cost of this reward.');
            $issued = EarnedReward::where('reward_option_id', $option->id)->whereNull('voided_at');
            abort_if($option->total_limit && (clone $issued)->count() >= $option->total_limit, 422, 'All available rewards have been claimed.');
            abort_if($option->member_limit && (clone $issued)->where('membership_id', $card->id)->count() >= $option->member_limit, 422, 'You have reached the per-member limit.');
            $currency = $shop->settings['currency'] ?? DB::table('platform_settings')->where('key', 'default_currency')->value('value') ?? 'USD';
            $earned = EarnedReward::create(['membership_id' => $card->id, 'name' => $option->name, 'kind' => $option->kind, 'value' => $option->value, 'currency' => $option->kind === 'fixed_discount' ? $currency : null, 'reward_option_id' => $option->id, 'expires_at' => $option->valid_days ? now()->addDays($option->valid_days) : null]);
            $base = ['business_id' => $shop->id, 'program_id' => $program->id, 'membership_id' => $card->id, 'user_id' => $customer->id, 'earned_reward_id' => $earned->id, 'created_at' => now()];
            $id = DB::table('loyalty_transactions')->insertGetId($base + ['type' => 'points_redeemed', 'amount' => -$option->points, 'idempotency_key' => $key, 'fingerprint' => $fingerprint]);
            DB::table('loyalty_transactions')->insert($base + ['type' => 'reward_issued', 'amount' => 0, 'reference_id' => $id]);
            $card->update(['balance' => $card->balance - $option->points]);
            Tenant::audit($shop->id, $customer->id, 'catalog.exchange', ['reward_id' => $earned->id, 'transaction_id' => $id]);
            LoyaltyNotice::dispatch($customer->id, 'Reward ready', $earned->name);

            return ['ok' => true, 'reward_id' => $earned->id, 'balance' => $card->balance];
        }, 3);
    }
}
