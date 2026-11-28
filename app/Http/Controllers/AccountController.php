<?php

namespace App\Http\Controllers;

use App\Domain\Tenant;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class AccountController extends Controller
{
    public function profile(Request $r)
    {
        abort_unless($r->user()->active, 403);

        return view('operations.account', ['mode' => 'profile']);
    }

    private function editable(Request $r): User
    {
        $u = $r->user();
        abort_unless($u->active && ! $u->demo_group, 403);

        return $u;
    }

    public function save(Request $r)
    {
        $u = $this->editable($r);
        $fields = $r->validate(['name' => 'required|string|max:120', 'language' => 'required|in:en,fr,ar']);
        $u->name = $fields['name'];
        $u->preferences = array_merge($u->preferences ?? [], ['language' => $fields['language'], 'email' => $r->boolean('email_updates'), 'marketing' => $r->boolean('marketing')]);
        $u->save();

        return back()->with('status', 'Preferences saved.');
    }

    public function password(Request $r)
    {
        $u = $this->editable($r);
        $r->validate(['current_password' => 'required|current_password', 'password' => 'required|string|min:12|max:72|confirmed']);
        $u->password = $r->input('password');
        $u->setRememberToken(Str::random(60));
        $u->save();
        DB::table('sessions')->where('user_id', $u->id)->where('id', '!=', $r->session()->getId())->delete();
        $r->session()->regenerate();

        return back()->with('status', 'Password changed.');
    }

    public function close(Request $r)
    {
        $u = $this->editable($r);
        abort_unless($u->role === 'customer', 403);
        $r->validate(['current_password' => 'required|current_password', 'confirm' => 'accepted']);
        DB::transaction(function () use ($u) {
            DB::table('password_reset_tokens')->where('email', $u->email)->delete();
            DB::table('sessions')->where('user_id', $u->id)->delete();
            DB::table('notifications')->where('notifiable_type', User::class)->where('notifiable_id', $u->id)->delete();
            $u->name = 'Former customer';
            $u->email = Str::uuid().'@deleted.invalid';
            $u->password = Str::random(60);
            $u->active = false;
            $u->preferences = [];
            $u->email_verified_at = null;
            $u->setRememberToken(null);
            $u->save();
            Tenant::audit(null, $u->id, 'customer.anonymized');
        });
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect('/');
    }

    public function forgot()
    {
        return view('operations.account', ['mode' => 'forgot']);
    }

    public function sendReset(Request $r)
    {
        $r->validate(['email' => 'required|email']);
        if (User::where('email', $r->email)->whereNull('demo_group')->where('active', true)->exists()) {
            Password::sendResetLink(['email' => $r->email, 'active' => true, 'demo_group' => null]);
        }

        return back()->with('status', 'If this account can be recovered, a reset link will arrive by email.');
    }

    public function resetForm(Request $r, string $token)
    {
        return view('operations.account', ['mode' => 'reset', 'token' => $token, 'email' => $r->query('email')]);
    }

    public function reset(Request $r)
    {
        $data = $r->validate(['email' => 'required|email', 'password' => 'required|string|min:12|max:72|confirmed', 'token' => 'required|string']);
        $result = Password::reset($data + ['active' => true, 'demo_group' => null], function (User $u, string $password) {
            $u->password = $password;
            $u->setRememberToken(Str::random(60));
            $u->save();
            DB::table('sessions')->where('user_id', $u->id)->delete();
            event(new PasswordReset($u));
        });

        return $result === Password::PASSWORD_RESET ? redirect('/login') : back()->withErrors(['email' => __($result)]);
    }

    public function verifyNotice()
    {
        return view('operations.account', ['mode' => 'verify']);
    }

    public function resend(Request $r)
    {
        $u = $this->editable($r);
        if (! $u->hasVerifiedEmail()) {
            $u->sendEmailVerificationNotification();
        }

        return back()->with('status', 'Verification request processed.');
    }

    public function verify(EmailVerificationRequest $r)
    {
        $r->fulfill();

        return redirect('/account')->with('status', 'Email verified.');
    }
}
