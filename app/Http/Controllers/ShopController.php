<?php

namespace App\Http\Controllers;

use App\Domain\Tenant;
use App\Jobs\SendProgramAnnouncement;
use App\Models\Program;
use App\Models\User;
use App\Services\Entitlements;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ShopController extends Controller
{
    private function owner(Request $r)
    {
        return Tenant::business($r->user(), 'manage');
    }

    public function subscription(Request $r)
    {
        $business = $this->owner($r);
        $id = $business->id;

        return view('operations.subscription', ['business' => $business, 'operator' => false, 'plan' => Entitlements::plan($id), 'usage' => Entitlements::usage($id),
            'subscription' => DB::table('subscriptions')->where('business_id', $id)->first(), 'payments' => DB::table('payments')->where('business_id', $id)->latest('id')->limit(40)->get(),
            'history' => DB::table('audit_logs')->where('business_id', $id)->whereIn('action', ['subscription.updated', 'payment.recorded'])->latest('id')->limit(30)->get()]);
    }

    private function page(Request $r, string $page)
    {
        $b = $this->owner($r);

        return view('operations.shop', ['page' => $page, 'business' => $b, 'programs' => Program::where('business_id', $b->id)->orderBy('name')->get(['id', 'name']), 'branches' => DB::table('branches')->where('business_id', $b->id)->orderBy('name')->get(),
            'staff' => User::where('business_id', $b->id)->whereIn('role', ['staff', 'manager'])->orderBy('name')->get(),
            'invites' => DB::table('staff_invitations')->where('business_id', $b->id)->whereNull('accepted_at')->where('expires_at', '>', now())->get()]);
    }

    public function settings(Request $r)
    {
        return $this->page($r, 'settings');
    }

    public function team(Request $r)
    {
        return $this->page($r, 'team');
    }

    public function locations(Request $r)
    {
        return $this->page($r, 'locations');
    }

    public function save(Request $r)
    {
        $b = $this->owner($r);
        $d = $r->validate(['name' => 'required|string|max:100', 'category' => 'nullable|string|max:100', 'accent' => 'required|regex:/^#[0-9A-Fa-f]{6}$/']);
        $b->name = $d['name'];
        $b->category = $d['category'];
        $b->settings = array_merge($b->settings ?? [], ['accent' => $d['accent']]);
        $b->save();

        return $r->expectsJson() ? response()->json(['ok' => true]) : back()->with('status', 'Business profile saved.');
    }

    public function branch(Request $r, int $id)
    {
        $b = $this->owner($r);
        $d = $r->validate(['name' => 'required|string|max:100', 'address' => 'nullable|string|max:255', 'opening_hours' => 'nullable|string|max:255', 'contact' => 'nullable|string|max:255']);
        $q = DB::table('branches')->where('business_id', $b->id)->where('id', $id);
        $q->firstOrFail();
        $q->update($d + ['active' => $r->boolean('active'), 'updated_at' => now()]);

        return back()->with('status', 'Location updated.');
    }

    private function assignment(Request $r, int $business): array
    {
        return $r->validate(['branch_id' => ['required', Rule::exists('branches', 'id')->where('business_id', $business)->where('active', true)], 'role' => 'required|in:staff,manager']);
    }

    public function staff(Request $r, int $id)
    {
        $b = $this->owner($r);
        $d = $this->assignment($r, $b->id);
        $member = User::where('business_id', $b->id)->whereIn('role', ['manager', 'staff'])->findOrFail($id);
        $member->forceFill($d + ['active' => $r->boolean('active')])->save();
        Tenant::audit($b->id, $r->user()->id, 'staff.updated', ['member' => $id]);

        return back()->with('status', 'Staff access updated.');
    }

    public function invite(Request $r)
    {
        $b = $this->owner($r);
        abort_if($r->user()->demo_group, 403);
        $d = $this->assignment($r, $b->id) + $r->validate(['email' => 'required|email|max:254|unique:users,email']);
        $token = Str::random(48);
        DB::transaction(function () use ($b, $d, $token, $r) {
            DB::table('businesses')->where('id', $b->id)->lockForUpdate()->firstOrFail();
            DB::table('staff_invitations')->where('business_id', $b->id)->where('email', $d['email'])->whereNull('accepted_at')->update(['expires_at' => now()]);
            DB::table('staff_invitations')->insert($d + ['business_id' => $b->id, 'digest' => hash('sha256', $token), 'expires_at' => now()->addDays(3), 'created_at' => now(), 'updated_at' => now()]);
            Tenant::audit($b->id, $r->user()->id, 'staff.invited');
        });
        $link = url('/invitation/'.$token);
        Mail::raw('Join '.$b->name." on Tenth. Your invitation expires in three days.\n".$link, fn ($m) => $m->to($d['email'])->subject('Your staff invitation'));

        return back()->with('status', 'Invitation sent through the configured mail transport.');
    }

    private function invitation(string $token)
    {
        return DB::table('staff_invitations')->where('digest', hash('sha256', $token))->whereNull('accepted_at')->where('expires_at', '>', now());
    }

    public function acceptForm(string $token)
    {
        $invite = $this->invitation($token)->firstOrFail();

        return view('operations.invite', compact('invite'));
    }

    public function accept(Request $r, string $token)
    {
        $d = $r->validate(['name' => 'required|string|max:100', 'password' => 'required|string|min:12|max:72|confirmed']);
        $user = DB::transaction(function () use ($token, $d) {
            $invite = $this->invitation($token)->lockForUpdate()->firstOrFail();
            Entitlements::assertOperational($invite->business_id);
            abort_unless(DB::table('branches')->where('id', $invite->branch_id)->where('business_id', $invite->business_id)->where('active', true)->exists(), 403);
            abort_if(User::where('email', $invite->email)->exists(), 409);
            $u = new User(['name' => $d['name'], 'email' => $invite->email, 'password' => $d['password']]);
            $u->forceFill(['email_verified_at' => now(), 'role' => $invite->role, 'branch_id' => $invite->branch_id, 'business_id' => $invite->business_id])->save();
            DB::table('staff_invitations')->where('id', $invite->id)->update(['accepted_at' => now()]);
            Tenant::audit($invite->business_id, $u->id, 'staff.joined');

            return $u;
        });
        Auth::login($user);
        $r->session()->regenerate();

        return redirect('/scanner');
    }

    public function announce(Request $request)
    {
        $business = $this->owner($request);
        abort_if($request->user()->demo_group, 403);
        $data = $request->validate([
            'program_id' => ['required', Rule::exists('programs', 'id')->where('business_id', $business->id)],
            'title' => 'required|string|max:90',
            'message' => 'required|string|max:450',
        ]);

        DB::transaction(function () use ($business, $request, $data) {
            Entitlements::assertOperational($business->id);
            SendProgramAnnouncement::dispatch($business->id, $data['program_id'], $data['title'], $data['message'])->afterCommit();
            Tenant::audit($business->id, $request->user()->id, 'program.announcement', ['program_id' => $data['program_id']]);
        });

        return back()->with('status', 'Announcement queued for customers who opted in.');
    }
}
