<?php

namespace App\Domain;

use App\Models\Branch;
use App\Models\Business;
use App\Models\Program;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class Workspace
{
    public function cards(): Builder
    {
        return DB::table('memberships as m')->join('programs as p', 'p.id', '=', 'm.program_id')->join('businesses as b', 'b.id', '=', 'm.business_id')->join('users as u', 'u.id', '=', 'm.user_id')
            ->select('m.id', 'm.program_id', 'm.business_id', 'm.user_id', 'm.code', 'm.balance', 'm.target', 'm.reward', 'm.created_at', 'm.balance_expires_at', 'p.name as program_name', 'p.public_id', 'p.template', 'p.catalog_points', 'p.type', 'p.design', 'b.name as business_name', 'u.name', 'u.email');
    }

    public function card(object $item): object
    {
        $item->design = json_decode($item->design ?? '{}', false);
        if ($item->balance_expires_at && now()->gte($item->balance_expires_at)) {
            $item->balance = 0;
        }

        return $item;
    }

    private function activity(): Builder
    {
        return DB::table('loyalty_transactions as t')->join('memberships as m', 'm.id', '=', 't.membership_id')->join('users as u', 'u.id', '=', 'm.user_id')->join('programs as p', 'p.id', '=', 'm.program_id')->leftJoin('branches as b', 'b.id', '=', 't.branch_id')
            ->select('t.id', 't.membership_id', 't.type', 't.amount', 't.reason', 't.created_at', 'u.name as customer_name', 'p.name as program_name', 'b.name as branch_name')->orderByDesc('t.created_at')->orderByDesc('t.id');
    }

    private function rewards(): Builder
    {
        return DB::table('earned_rewards as r')->join('memberships as m', 'm.id', '=', 'r.membership_id')->join('programs as p', 'p.id', '=', 'm.program_id')->join('users as u', 'u.id', '=', 'm.user_id')->select('r.id', 'r.membership_id', 'r.name', 'r.kind', 'r.value', 'r.currency', 'r.expires_at', 'r.redeemed_at', 'r.voided_at', 'r.created_at as issued_at', 'r.created_at', 'p.name as program_name', 'u.name as customer_name')->orderByDesc('r.id');
    }

    private function status(object $reward): object
    {
        $reward->status = match (true) {
            (bool) $reward->voided_at => 'voided',
            (bool) $reward->redeemed_at => 'redeemed',
            (bool) $reward->expires_at && now()->gte($reward->expires_at) => 'expired',
            default => 'available',
        };

        return $reward;
    }

    public function customer(User $user, bool $export = false): array
    {
        $activity = $this->activity()->where('m.user_id', $user->id);
        $rewards = $this->rewards()->where('m.user_id', $user->id);
        if (! $export) {
            $activity->limit(100);
            $rewards->limit(200);
        }

        return ['user' => $user, 'business' => null,
            'cards' => $this->cards()->where('m.user_id', $user->id)->orderByDesc('m.id')->get()->map($this->card(...)),
            'activity' => $activity->get(), 'rewards' => $rewards->get()->map($this->status(...)),
            'notifications' => $user->notifications()->latest()->limit(50)->get(['id', 'data', 'read_at', 'created_at']),
        ];
    }

    public function merchant(User $user, array $params): array
    {
        $business = Tenant::business($user);
        $limited = in_array($user->role, ['staff', 'manager'], true) && $user->branch_id;
        $branches = Branch::where('business_id', $business->id)->when($limited, fn ($q) => $q->whereKey($user->branch_id))->get();
        $programs = Program::where('business_id', $business->id)->latest('id')->get()->filter(fn ($p) => ! $limited || ! $p->eligible_branches || in_array($user->branch_id, $p->eligible_branches, true))->values();
        $cards = $this->cards()->where('m.business_id', $business->id)->whereIn('m.program_id', $programs->pluck('id'));
        if ($term = $params['search'] ?? null) {
            $cards->where(fn ($q) => $q->whereLike('u.name', '%'.$term.'%')->orWhereLike('u.email', '%'.$term.'%'));
        }
        $directory = $user->role === 'staff' ? null : $cards->orderByDesc('m.id')->paginate(30, ['*'], 'page', $params['page'] ?? 1);
        $from = $params['from'] ?? now()->subDays(29)->toDateString();
        $to = $params['to'] ?? today()->toDateString();
        $dates = [$from.' 00:00:00', $to.' 23:59:59'];
        $activity = $this->activity()->where('t.business_id', $business->id)->when($limited, fn ($q) => $q->where('t.branch_id', $user->branch_id))->whereBetween('t.created_at', $dates)->limit(100)->get();
        $items = ['user' => $user, 'business' => $business, 'programs' => $programs, 'branches' => $branches, 'activity' => $activity, 'customers' => $directory ? collect($directory->items())->map($this->card(...)) : [], 'customer_page' => ['page' => $directory?->currentPage() ?? 1, 'last_page' => $directory?->lastPage() ?? 1, 'total' => $directory?->total() ?? 0]];
        if ($user->role === 'staff') {
            return $items + ['staff' => [], 'rewards' => [], 'metrics' => []];
        }
        $rewards = $this->rewards()->where('m.business_id', $business->id)->whereIn('m.program_id', $programs->pluck('id'))->whereBetween('r.created_at', $dates)->limit(200)->get()->map($this->status(...));
        $staff = User::where('business_id', $business->id)->when($limited, fn ($q) => $q->where('branch_id', $user->branch_id))->get(['id', 'name', 'role', 'branch_id', 'active']);

        return $items + ['staff' => $staff, 'rewards' => $rewards, 'metrics' => $this->metrics($business, $dates, $limited ? $user->branch_id : null, $programs->pluck('id')->all())];
    }

    private function metrics(Business $business, array $dates, ?int $branchId, array $programs): array
    {
        $ledger = DB::table('loyalty_transactions as t')->where('t.business_id', $business->id)->when($branchId, fn ($q) => $q->where('t.branch_id', $branchId))->whereBetween('t.created_at', $dates);
        $members = DB::table('memberships')->where('business_id', $business->id)->whereIn('program_id', $programs);
        $awards = (clone $ledger)->join('memberships as m', 'm.id', '=', 't.membership_id')->whereIn('t.type', ['stamp_awarded', 'points_earned']);
        $visits = (clone $awards)->select('m.user_id')->groupBy('m.user_id');
        $active = (clone $visits)->get()->count();
        $returning = (clone $visits)->havingRaw('COUNT(*) >= 2')->get()->count();
        $issue = (clone $ledger)->where('t.type', 'reward_issued')->count();
        $redeem = (clone $ledger)->where('t.type', 'reward_redeemed')->count();
        $cohort = DB::table('earned_rewards as r')->join('loyalty_transactions as t', 't.earned_reward_id', '=', 'r.id')->where('t.type', 'reward_issued')->where('t.business_id', $business->id)->when($branchId, fn ($q) => $q->where('t.branch_id', $branchId))->whereBetween('t.created_at', $dates)->whereNotNull('r.redeemed_at')->where('r.redeemed_at', '<=', $dates[1])->count();
        $enrollments = (clone $members)->selectRaw('user_id, MIN(created_at) as first_enrolled')->groupBy('user_id');

        return [
            'total_customers' => (clone $members)->distinct()->count('user_id'), 'active_customers' => $active,
            'new_customers' => DB::query()->fromSub($enrollments, 'joined')->whereBetween('first_enrolled', $dates)->count(),
            'stamps_awarded' => (int) (clone $ledger)->where('t.type', 'stamp_awarded')->sum('amount'),
            'points_awarded' => (int) (clone $ledger)->where('t.type', 'points_earned')->sum('amount'),
            'rewards_issued' => $issue, 'rewards_redeemed' => $redeem,
            'redemption_rate' => $issue ? round(100 * $cohort / $issue, 1) : 0,
            'returning_rate' => $active ? round(100 * $returning / $active, 1) : 0,
            'visits' => (clone $awards)->count(),
            'timeline' => (clone $awards)->selectRaw('DATE(t.created_at) as date, COUNT(*) as visits')->groupByRaw('DATE(t.created_at)')->orderBy('date')->get(),
            'enrollments' => (clone $members)->whereBetween('created_at', $dates)->selectRaw('DATE(created_at) as date, COUNT(*) as count')->groupByRaw('DATE(created_at)')->orderBy('date')->get(),
            'program_performance' => (clone $awards)->join('programs as p', 'p.id', '=', 't.program_id')->selectRaw('p.id,p.name,COUNT(*) as visits')->groupBy('p.id', 'p.name')->orderByDesc('visits')->get(),
            'branch_performance' => (clone $awards)->join('branches as b', 'b.id', '=', 't.branch_id')->selectRaw('b.id,b.name,COUNT(*) as visits')->groupBy('b.id', 'b.name')->orderByDesc('visits')->get(),
            'from' => substr($dates[0], 0, 10), 'to' => substr($dates[1], 0, 10),
        ];
    }
}
