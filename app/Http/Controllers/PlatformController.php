<?php

namespace App\Http\Controllers;

use App\Domain\Tenant;
use App\Services\Entitlements;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PlatformController extends Controller
{
    public function index(Request $request, string $section = 'overview')
    {
        $actor = $request->user();
        abort_unless($actor && $actor->active && $actor->role === 'admin', 403);
        $businesses = DB::table('businesses')->where('demo_group', $actor->demo_group);
        $users = DB::table('users')->where('demo_group', $actor->demo_group);
        $audit = DB::table('audit_logs')->where(function ($q) use ($businesses, $users) {
            $q->whereIn('business_id', (clone $businesses)->select('id'))
                ->orWhereIn('user_id', (clone $users)->select('id'));
        });
        if (! $actor->demo_group) {
            Tenant::audit(null, $actor->id, 'platform.view', ['section' => $section]);
        }
        $lookup = trim((string) $request->query('q', ''));
        $plans = DB::table('subscription_plans')->orderBy('id')->get();
        $counts = ['businesses' => (clone $businesses)->count(), 'users' => (clone $users)->count(),
            'programs' => DB::table('programs')->whereIn('business_id', (clone $businesses)->select('id'))->count(),
            'redemptions' => DB::table('loyalty_transactions')->whereIn('business_id', (clone $businesses)->select('id'))->where('type', 'reward_redeemed')->count()];
        $payments = DB::table('payments')->joinSub((clone $businesses)->select('id', 'name'), 'b', 'payments.business_id', '=', 'b.id')
            ->select('payments.*', 'b.name as business')->orderByDesc('payments.id');

        return view('operations.admin', [
            'section' => $section, 'plans' => $plans, 'counts' => $counts, 'lookup' => $lookup,
            'businesses' => (clone $businesses)->where('name', 'like', "%{$lookup}%")->orderBy('name')->paginate(25),
            'users' => (clone $users)->where(function ($q) use ($lookup) {
                $q->where('email', 'like', "%{$lookup}%")->orWhere('name', 'like', "%{$lookup}%");
            })->orderBy('name')->paginate(35),
            'audits' => $audit->orderByDesc('id')->paginate(40), 'payments' => $payments->paginate(35),
            'settings' => $actor->demo_group ? [] : Entitlements::settings(), 'readOnly' => (bool) $actor->demo_group,
        ]);
    }

    private function operator(Request $request): int
    {
        $u = $request->user();
        abort_unless($u && $u->active && $u->role === 'admin' && ! $u->demo_group, 403);

        return $u->id;
    }

    public function detail(Request $request, int $id)
    {
        $u = $request->user();
        abort_unless($u && $u->active && $u->role === 'admin', 403);
        $business = DB::table('businesses')->where('demo_group', $u->demo_group)->where('id', $id)->firstOrFail();
        Tenant::audit($id, $u->id, 'platform.business.view');

        return view('operations.subscription', [
            'business' => $business, 'plan' => Entitlements::plan($id), 'usage' => Entitlements::usage($id),
            'subscription' => DB::table('subscriptions')->where('business_id', $id)->first(),
            'payments' => DB::table('payments')->where('business_id', $id)->latest('id')->limit(40)->get(),
            'history' => DB::table('audit_logs')->where('business_id', $id)->whereIn('action', ['subscription.updated', 'payment.recorded', 'business.status'])->latest('id')->limit(30)->get(),
            'plans' => DB::table('subscription_plans')->where('active', true)->get(), 'operator' => ! $u->demo_group,
        ]);
    }

    public function plan(Request $request, ?int $id = null)
    {
        $actor = $this->operator($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:70'],
            'customer_limit' => 'nullable|integer|between:0,100000000', 'branch_limit' => 'nullable|integer|between:0,100000',
            'program_limit' => 'nullable|integer|between:0,100000', 'monthly_price' => 'required|integer|between:0,100000000',
            'annual_price' => 'required|integer|between:0,100000000', 'trial_days' => 'required|integer|between:0,365',
        ]);
        DB::transaction(function () use ($id, $data, $actor, $request) {
            $table = DB::table('subscription_plans');
            $data['updated_at'] = now();
            if ($id !== null) {
                $plan = $table->where('id', $id)->lockForUpdate()->firstOrFail();
                $data['active'] = $plan->slug === 'free' || $request->boolean('active');
                $table->update($data);
            } else {
                $id = $table->insertGetId($data + ['slug' => Str::uuid()->toString(), 'created_at' => now()]);
            }
            Tenant::audit(null, $actor, 'plan.saved', ['plan_id' => $id]);
        });

        return back()->with('status', __('Plan saved.'));
    }

    public function business(Request $request, int $id)
    {
        $actor = $this->operator($request);
        $data = $request->validate(['status' => ['required', Rule::in(['active', 'suspended'])]]);
        DB::transaction(function () use ($actor, $id, $data) {
            $q = DB::table('businesses')->whereNull('demo_group')->where('id', $id);
            $q->lockForUpdate()->firstOrFail();
            $q->update($data + ['updated_at' => now()]);
            Tenant::audit($id, $actor, 'business.status', $data);
        });

        return back()->with('status', __('Business updated.'));
    }

    public function subscription(Request $request, int $id)
    {
        $actor = $this->operator($request);
        $data = $request->validate(['plan_id' => ['required', Rule::exists('subscription_plans', 'id')->where('active', true)],
            'interval' => ['required', Rule::in(['monthly', 'annual'])], 'status' => ['required', Rule::in(['active', 'trial', 'cancelled'])],
            'renews_at' => 'nullable|required_if:status,trial|date_format:Y-m-d', 'grace_days' => 'required|integer|between:0,90']);
        DB::transaction(function () use ($id, $data, $actor) {
            DB::table('businesses')->where('id', $id)->whereNull('demo_group')->lockForUpdate()->firstOrFail();
            $q = DB::table('subscriptions')->where('business_id', $id);
            $before = $q->first();
            $data['updated_at'] = now();
            if ($before) {
                $q->update($data);
            } else {
                $q->insert($data + ['business_id' => $id, 'created_at' => now()]);
            }
            Tenant::audit($id, $actor, 'subscription.updated', ['before' => $before, 'after' => $data]);
        });

        return back()->with('status', __('Subscription saved.'));
    }

    public function payment(Request $request, int $id)
    {
        $actor = $this->operator($request);
        $data = $request->validate(['amount_minor' => 'required|integer|between:1,99999999999',
            'currency' => 'required|string|size:3|regex:/^[A-Z]{3}$/', 'received_on' => 'required|date_format:Y-m-d|before_or_equal:today',
            'reference' => ['required', 'string', 'max:100', Rule::unique('payments', 'reference')->where('business_id', $id)]]);
        DB::transaction(function () use ($id, $data, $actor) {
            DB::table('businesses')->where('id', $id)->whereNull('demo_group')->lockForUpdate()->firstOrFail();
            $payment = DB::table('payments')->insertGetId($data + ['business_id' => $id, 'user_id' => $actor, 'created_at' => now()]);
            Tenant::audit($id, $actor, 'payment.recorded', ['payment_id' => $payment]);
        });

        return back()->with('status', __('Payment recorded.'));
    }

    public function settings(Request $request)
    {
        $actor = $this->operator($request);
        $data = $request->validate(['app_name' => 'required|string|max:75', 'contact_email' => 'nullable|email|max:254',
            'footer_text' => 'nullable|string|max:180', 'default_language' => ['required', Rule::in(['en', 'fr', 'ar'])],
            'default_currency' => 'required|string|regex:/^[A-Z]{3}$/', 'support_info' => 'nullable|string|max:500']);
        $request->validate(['logo' => 'nullable|file|mimes:png,jpg,jpeg,webp|max:1024|dimensions:max_width=1600,max_height=1600', 'favicon' => 'nullable|file|mimes:png|max:256|dimensions:max_width=512,max_height=512']);
        foreach (['logo', 'favicon'] as $field) {
            if (! $request->hasFile($field)) {
                continue;
            }
            abort_unless(function_exists('imagecreatefromstring'), 422, 'Install the PHP GD extension to upload a brand image.');
            $image = imagecreatefromstring(file_get_contents($request->file($field)->getRealPath()));
            abort_unless($image !== false, 422, 'Could not read this image.');
            imagesavealpha($image, true);
            ob_start();
            imagepng($image);
            $png = ob_get_clean();
            $file = hash('sha256', $png).'.png';
            abort_unless(Storage::disk('local')->put('branding/'.$file, $png), 500);
            $data[$field.'_url'] = '/branding/'.$file;
        }
        foreach (['subscriptions_enabled', 'maintenance'] as $key) {
            $data[$key] = $request->boolean($key) ? '1' : '0';
        }
        DB::transaction(function () use ($data, $actor) {
            foreach ($data as $key => $value) {
                DB::table('platform_settings')->updateOrInsert(['key' => $key], ['value' => (string) $value]);
            }
            Tenant::audit(null, $actor, 'platform.settings.saved', ['fields' => array_keys($data)]);
        });

        return back()->with('status', __('Settings saved.'));
    }
}
