<?php

namespace App\Domain;

use App\Events\LoyaltyNotice;
use App\Models\Business;
use App\Models\EarnedReward;
use App\Models\Membership;
use App\Models\Program;
use App\Models\User;
use App\Services\Entitlements;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Loyalty
{
    public static function available(Program $program): bool
    {
        $today = today()->toDateString();

        return $program->status === 'active' && (! $program->starts_at || $program->starts_at <= $today) && (! $program->ends_at || $program->ends_at >= $today);
    }

    public function join(User $customer, string $id): Membership
    {
        abort_unless($customer->role === 'customer' && $customer->active, 403);

        return DB::transaction(function () use ($customer, $id) {
            $found = Program::where('public_id', $id)->firstOrFail();
            $business = Business::lockForUpdate()->findOrFail($found->business_id);
            $program = Program::findOrFail($found->id);
            abort_unless($business->demo_group === $customer->demo_group && $business->status === 'active', 404);
            $existing = Membership::where('user_id', $customer->id)->where('program_id', $program->id)->first();
            if ($existing) {
                return $existing;
            }
            abort_unless(self::available($program), 422, 'This program is closed for enrollment.');
            Entitlements::assertOperational($business->id);
            if (! Membership::where('business_id', $business->id)->where('user_id', $customer->id)->exists()) {
                Entitlements::assertCanAdd($business->id, 'customers');
            }
            $membership = Membership::create(['business_id' => $business->id, 'user_id' => $customer->id, 'program_id' => $program->id, 'target' => $program->target, 'reward' => $program->reward, 'code' => Str::random(32), 'balance' => 0]);
            Tenant::audit($business->id, $customer->id, 'membership.joined', ['membership_id' => $membership->id]);
            LoyaltyNotice::dispatch($customer->id, 'Welcome to '.$program->name, 'Your loyalty card is ready.');

            return $membership;
        }, 3);
    }

    private function begin(User $actor, int $branch): Business
    {
        $business = Business::lockForUpdate()->findOrFail($actor->business_id);
        Tenant::business($actor);
        Entitlements::assertOperational($business->id);
        Tenant::branch($actor, $branch);

        return $business;
    }

    private function existing(int $business, string $key, string $fingerprint): ?array
    {
        $row = DB::table('loyalty_transactions')->where('business_id', $business)->where('idempotency_key', $key)->first();
        if (! $row) {
            return null;
        }
        abort_unless(hash_equals($row->fingerprint, $fingerprint), 409, 'This request key belongs to a different operation.');

        return ['ok' => true, 'transaction_id' => $row->id, 'replayed' => true];
    }

    private function record(Membership $card, ?User $actor, ?int $branch, string $type, int $amount, array $extra = []): int
    {
        return DB::table('loyalty_transactions')->insertGetId([
            'business_id' => $card->business_id, 'program_id' => $card->program_id, 'membership_id' => $card->id,
            'branch_id' => $branch, 'user_id' => $actor?->id, 'type' => $type, 'amount' => $amount, 'created_at' => now(),
        ] + $extra);
    }

    private function checkBranch(Program $program, int $branch): void
    {
        abort_if($program->eligible_branches && ! in_array($branch, $program->eligible_branches, true), 422, 'This card is unavailable at this branch.');
    }

    public function expire(Membership $card): void
    {
        if ($card->balance_expires_at && $card->balance_expires_at->isPast() && $card->balance) {
            $this->record($card, null, null, 'expiration', -$card->balance);
            $card->update(['balance' => 0, 'balance_expires_at' => null]);
        }
    }

    public function award(User $actor, array $data, bool $adjust = false): array
    {
        return DB::transaction(function () use ($actor, $data, $adjust) {
            $branch = (int) $data['branch_id'];
            $business = $this->begin($actor, $branch);
            abort_if($adjust && ! in_array($actor->role, ['owner', 'manager']), 403);
            $key = $data['idempotency_key'];
            $fingerprint = hash('sha256', json_encode([$adjust ? 'adjust' : 'award', $actor->id, (int) $data['membership_id'], $branch, (int) ($data['amount'] ?? 1), (int) ($data['purchase_minor'] ?? 0), $data['reason'] ?? null]));
            if ($prior = $this->existing($business->id, $key, $fingerprint)) {
                return $prior;
            }
            $card = Membership::where('business_id', $business->id)->lockForUpdate()->findOrFail($data['membership_id']);
            $program = Program::findOrFail($card->program_id);
            $this->checkBranch($program, $branch);
            abort_unless(self::available($program), 422, 'This program is inactive.');
            $this->expire($card);
            $amount = (int) ($data['amount'] ?? 1);
            if (! $adjust) {
                abort_if($card->last_award_at && $card->last_award_at->copy()->addSeconds($program->min_interval)->isFuture(), 422, 'Please wait before recording another visit.');
                if ($program->type === 'points') {
                    $amount = $program->minor_units_per_point ? intdiv((int) ($data['purchase_minor'] ?? 0), $program->minor_units_per_point) : $program->points_per_purchase;
                    abort_unless($amount > 0 && $amount <= 100000, 422, 'Purchase amount is outside this program’s earning range.');
                } else {
                    abort_unless($amount > 0 && $amount <= $program->max_award, 422, 'Stamp quantity exceeds this program’s limit.');
                }
            }
            $balance = $card->balance + $amount;
            abort_if($balance < 0, 422, 'The adjustment exceeds the available balance.');
            abort_if($balance > 2000000000, 422, 'This card reached the maximum supported balance.');
            $catalog = $program->type === 'points' && $program->catalog_points;
            $cycles = $catalog ? 0 : intdiv($balance, $card->target);
            abort_if($cycles > 100, 422, 'A single operation may issue up to 100 rewards.');
            $type = $adjust ? 'adjustment' : ($program->type === 'points' ? 'points_earned' : 'stamp_awarded');
            $id = $this->record($card, $actor, $branch, $type, $amount, ['reason' => $data['reason'] ?? null, 'idempotency_key' => $key, 'fingerprint' => $fingerprint]);
            for ($i = 0; $i < $cycles; $i++) {
                $reward = EarnedReward::create(['membership_id' => $card->id, 'name' => $card->reward, 'expires_at' => $program->reward_days ? now()->addDays($program->reward_days) : null]);
                $this->record($card, $actor, $branch, 'reward_issued', -$card->target, ['reference_id' => $id, 'earned_reward_id' => $reward->id]);
            }
            $card->balance = $catalog ? $balance : $balance % $card->target;
            if (! $adjust) {
                $card->last_award_at = now();
                $card->balance_expires_at = $program->balance_days ? now()->addDays($program->balance_days) : null;
            }
            $card->save();
            if ($cycles) {
                LoyaltyNotice::dispatch($card->user_id, 'Reward unlocked', $card->reward);
            }
            Tenant::audit($business->id, $actor->id, $type, ['transaction_id' => $id]);

            return ['ok' => true, 'transaction_id' => $id, 'balance' => $card->balance, 'rewards_issued' => $cycles];
        }, 3);
    }

    public function token(User $customer, int $rewardId): array
    {
        return DB::transaction(function () use ($customer, $rewardId) {
            abort_unless($customer->role === 'customer' && $customer->active, 403);
            $reward = EarnedReward::whereIn('membership_id', Membership::where('user_id', $customer->id)->select('id'))->lockForUpdate()->findOrFail($rewardId);
            $card = Membership::findOrFail($reward->membership_id);
            abort_unless(Business::whereKey($card->business_id)->where('status', 'active')->exists(), 422, 'This business is suspended.');
            $this->eligible($reward);
            $token = Str::random(32);
            $until = now()->addMinutes(3);
            DB::table('reward_tokens')->where('earned_reward_id', $reward->id)->whereNull('used_at')->update(['used_at' => now()]);
            DB::table('reward_tokens')->insert(['earned_reward_id' => $reward->id, 'digest' => hash('sha256', $token), 'expires_at' => $until]);

            return ['token' => $token, 'expires_at' => $until->toIso8601String()];
        }, 3);
    }

    private function eligible(EarnedReward $reward): void
    {
        abort_if($reward->redeemed_at || $reward->voided_at || $reward->expires_at?->isPast(), 422, 'This reward is no longer available.');
    }

    public function verify(User $actor, int $branch, string $rawToken): array
    {
        $business = Tenant::business($actor);
        Tenant::branch($actor, $branch);
        [$token, $reward] = $this->resolveToken($business->id, $branch, hash('sha256', $rawToken), false);

        return ['reward' => $reward->name, 'expires_at' => $token->expires_at];
    }

    private function resolveToken(int $business, int $branch, string $digest, bool $lock): array
    {
        $query = DB::table('reward_tokens as t')
            ->join('earned_rewards as r', 'r.id', '=', 't.earned_reward_id')
            ->join('memberships as m', 'm.id', '=', 'r.membership_id')
            ->where('m.business_id', $business)->where('t.digest', $digest)->select('t.*');
        $token = ($lock ? $query->lockForUpdate() : $query)->first();
        abort_unless($token && ! $token->used_at && now()->lt($token->expires_at), 422, 'The reward code is invalid or has expired.');
        $rewardQuery = EarnedReward::query();
        $reward = ($lock ? $rewardQuery->lockForUpdate() : $rewardQuery)->findOrFail($token->earned_reward_id);
        $this->eligible($reward);
        $card = Membership::findOrFail($reward->membership_id);
        $this->checkBranch(Program::findOrFail($card->program_id), $branch);

        return [$token, $reward, $card];
    }

    public function redeem(User $actor, array $data): array
    {
        return DB::transaction(function () use ($actor, $data) {
            $branch = (int) $data['branch_id'];
            $business = $this->begin($actor, $branch);
            $digest = hash('sha256', $data['token']);
            $fingerprint = hash('sha256', json_encode(['redeem', $actor->id, $branch, $digest]));
            if ($prior = $this->existing($business->id, $data['idempotency_key'], $fingerprint)) {
                return $prior;
            }
            [$token, $reward, $card] = $this->resolveToken($business->id, $branch, $digest, true);
            DB::table('reward_tokens')->where('id', $token->id)->update(['used_at' => now()]);
            $reward->update(['redeemed_at' => now()]);
            $id = $this->record($card, $actor, $branch, 'reward_redeemed', 0, ['idempotency_key' => $data['idempotency_key'], 'fingerprint' => $fingerprint, 'earned_reward_id' => $reward->id]);
            Tenant::audit($business->id, $actor->id, 'reward_redeemed', ['transaction_id' => $id]);
            LoyaltyNotice::dispatch($card->user_id, 'Reward redeemed', $reward->name);

            return ['ok' => true, 'transaction_id' => $id];
        }, 3);
    }

    public function reverse(User $actor, int $transaction, array $data): array
    {
        return DB::transaction(function () use ($actor, $transaction, $data) {
            $branch = (int) $data['branch_id'];
            $business = $this->begin($actor, $branch);
            abort_unless(in_array($actor->role, ['owner', 'manager']), 403);
            $fingerprint = hash('sha256', json_encode(['reverse', $actor->id, $transaction, $branch, $data['reason']]));
            if ($prior = $this->existing($business->id, $data['idempotency_key'], $fingerprint)) {
                return $prior;
            }
            $row = DB::table('loyalty_transactions')->where('business_id', $business->id)->where('id', $transaction)->firstOrFail();
            abort_unless($row->branch_id === $branch && in_array($row->type, ['stamp_awarded', 'points_earned', 'adjustment']), 422, 'Only original awards and adjustments from this branch can be reversed.');
            abort_if(DB::table('loyalty_transactions')->where('reference_id', $transaction)->where('type', 'reversal')->exists(), 409, 'This operation was already reversed.');
            $card = Membership::lockForUpdate()->findOrFail($row->membership_id);
            $this->expire($card);
            $issues = DB::table('loyalty_transactions')->where('reference_id', $transaction)->where('type', 'reward_issued')->get();
            $delta = -$row->amount - $issues->sum('amount');
            $catalog = Program::whereKey($card->program_id)->where('catalog_points', true)->exists();
            abort_if($card->balance + $delta < 0 || (! $catalog && $card->balance + $delta >= $card->target), 422, 'Later activity must be reversed first.');
            foreach ($issues as $issue) {
                $reward = EarnedReward::lockForUpdate()->findOrFail($issue->earned_reward_id);
                abort_if($reward->redeemed_at, 422, 'An issued reward was already redeemed.');
                $reward->update(['voided_at' => now()]);
            }
            $id = $this->record($card, $actor, $branch, 'reversal', $delta, ['reference_id' => $transaction, 'reason' => $data['reason'], 'idempotency_key' => $data['idempotency_key'], 'fingerprint' => $fingerprint]);
            $card->update(['balance' => $card->balance + $delta]);
            Tenant::audit($business->id, $actor->id, 'reversal', ['transaction_id' => $id]);

            return ['ok' => true, 'transaction_id' => $id, 'balance' => $card->balance];
        }, 3);
    }
}
