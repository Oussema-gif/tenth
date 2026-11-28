<?php

namespace App\Http\Controllers;

use App\Domain\Catalog;
use App\Domain\Tenant;
use App\Domain\Workspace;
use App\Models\Business;
use App\Models\EarnedReward;
use App\Models\Membership;
use App\Models\Program;
use App\Models\RewardOption;
use App\Services\Entitlements;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CatalogController
{
    public function manage(Request $r)
    {
        $business = Tenant::business($r->user(), 'manage');

        return view('loyalty.catalog', ['programs' => Program::where('business_id', $business->id)->where('type', 'points')->orderBy('name')->get(),
            'options' => RewardOption::where('business_id', $business->id)->orderBy('name')->get(), 'business' => $business]);
    }

    public function save(Request $r, ?int $id = null)
    {
        $business = Tenant::business($r->user(), 'manage');
        $data = $r->validate(['program_id' => ['required', 'integer'], 'name' => ['required', 'string', 'max:120'], 'kind' => ['required', Rule::in(['free_product', 'fixed_discount', 'percentage_discount', 'service', 'custom'])],
            'points' => ['required', 'integer', 'between:1,100000'], 'value' => ['nullable', 'integer', 'between:1,10000000'], 'member_limit' => ['nullable', 'integer', 'between:1,1000000'],
            'total_limit' => ['nullable', 'integer', 'between:1,1000000'], 'valid_days' => ['nullable', 'integer', 'between:1,3650'], 'starts_at' => ['nullable', 'date_format:Y-m-d'], 'ends_at' => ['nullable', 'date_format:Y-m-d']]);
        $data['active'] = $r->boolean('active');
        abort_if(($data['starts_at'] ?? false) && ($data['ends_at'] ?? false) && $data['ends_at'] < $data['starts_at'], 422, 'Choose an end date after the start date.');
        if (in_array($data['kind'], ['percentage_discount', 'fixed_discount'], true)) {
            abort_unless(! empty($data['value']) && ($data['kind'] !== 'percentage_discount' || $data['value'] <= 100), 422, 'Set a positive discount amount or a percentage between 1 and 100.');
        } else {
            $data['value'] = null;
        }
        DB::transaction(function () use ($business, $id, $data, $r) {
            Business::lockForUpdate()->findOrFail($business->id);
            Entitlements::assertOperational($business->id);
            $program = Program::where('business_id', $business->id)->where('type', 'points')->findOrFail($data['program_id']);
            $option = $id ? RewardOption::where('business_id', $business->id)->findOrFail($id) : new RewardOption(['business_id' => $business->id]);
            abort_if($id && $option->program_id !== $program->id, 422, 'A catalog entry must stay with its original program.');
            $option->fill($data)->save();
            Tenant::audit($business->id, $r->user()->id, 'catalog.saved', ['option_id' => $option->id]);
        }, 3);

        return redirect('/catalog')->with('status', __('Reward saved.'));
    }

    public function mode(Request $r, int $id)
    {
        $business = Tenant::business($r->user(), 'manage');
        DB::transaction(function () use ($business, $id, $r) {
            Business::lockForUpdate()->findOrFail($business->id);
            Entitlements::assertOperational($business->id);
            $program = Program::where('business_id', $business->id)->where('type', 'points')->findOrFail($id);
            abort_if($program->catalog_points, 422, 'The customer-choice catalog is already enabled.');
            abort_unless(RewardOption::where('program_id', $id)->where('active', true)->exists(), 422, 'Create an active catalog reward first.');
            $program->update(['catalog_points' => true]);
            $program->recordVersion($r->user()->id);
            Tenant::audit($business->id, $r->user()->id, 'catalog.enabled', ['program_id' => $id]);
        }, 3);

        return back()->with('status', __('Customers can now save and exchange points.'));
    }

    public function wallet(Request $r)
    {
        abort_unless($r->user()->role === 'customer', 403);
        $cards = Membership::where('user_id', $r->user()->id)->get()->keyBy('program_id');
        $programs = Program::whereIn('id', $cards->keys())->where('catalog_points', true)->where('status', 'active')->whereIn('business_id', Business::where('status', 'active')->select('id'))->get()->keyBy('id');

        return view('loyalty.wallet-catalog', ['cards' => $cards, 'programs' => $programs, 'options' => RewardOption::whereIn('program_id', $programs->keys())->where('active', true)->get()->filter(fn ($o) => $o->available())]);
    }

    public function exchange(Request $r, Catalog $catalog, int $id)
    {
        $data = $r->validate(['idempotency_key' => ['required', 'string', 'min:8', 'max:100']]);
        $result = $catalog->exchange($r->user(), $id, $data['idempotency_key']);

        return $r->expectsJson() ? $result : redirect('/wallet/catalog')->with('status', __('Reward added. Open your wallet to display its redemption code.'));
    }

    public function history(Request $r, Workspace $workspace, int $id)
    {
        $user = $r->user();
        $query = $workspace->cards();
        $branch = null;
        if ($r->is('wallet/*')) {
            abort_unless($user->role === 'customer', 403);
            $query->where('m.user_id', $user->id);
        } else {
            $business = Tenant::business($user);
            abort_unless(in_array($user->role, ['owner', 'manager']), 403);
            $query->where('m.business_id', $business->id);
            $branch = $user->role === 'manager' ? $user->branch_id : null;
        }
        $card = $workspace->card($query->where('m.id', $id)->firstOrFail());
        $program = Program::findOrFail($card->program_id);
        abort_if($branch && $program->eligible_branches && ! in_array($branch, $program->eligible_branches, true), 403);
        $rows = DB::table('loyalty_transactions')->where('membership_id', $id)->when($branch, fn ($q) => $q->where('branch_id', $branch))->orderByDesc('id')->paginate(30);
        $rewards = EarnedReward::where('membership_id', $id)->orderByDesc('id')->limit(50)->get();

        return view('loyalty.history', compact('card', 'rows', 'rewards'));
    }
}
