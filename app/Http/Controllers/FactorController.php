<?php

namespace App\Http\Controllers;

use App\Domain\Tenant;
use App\Services\Authenticator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FactorController
{
    private function actor(Request $r)
    {
        $u = $r->user();
        abort_unless($u && ! $u->demo_group && $u->active && in_array($u->role, ['admin', 'owner'], true), 403);

        return $u;
    }

    public function show(Request $r)
    {
        $u = $this->actor($r);

        return view('operations.factor', ['enabled' => DB::table('account_factors')->where('user_id', $u->id)->exists(), 'challenge' => $r->is('two-factor/challenge')]);
    }

    public function begin(Request $r, Authenticator $auth)
    {
        $u = $this->actor($r);
        $r->validate(['current_password' => 'required|current_password']);
        abort_if(DB::table('account_factors')->where('user_id', $u->id)->exists(), 409);
        $r->session()->put('pending_factor', [$u->id, $auth->secret(), time() + 600]);

        return redirect('/two-factor');
    }

    public function confirm(Request $r, Authenticator $auth)
    {
        $u = $this->actor($r);
        [$id,$secret,$expires] = $r->session()->get('pending_factor', [null, null, 0]);
        abort_unless($id === $u->id && $expires >= time(), 403);
        $counter = $auth->match($secret, (string) $r->input('code'), 0);
        if ($counter === null) {
            throw ValidationException::withMessages(['code' => 'Check the authenticator code.']);
        }
        $codes = array_map(fn () => bin2hex(random_bytes(8)), range(1, 8));
        DB::transaction(function () use ($u, $codes, $secret, $counter) {
            DB::table('account_factors')->insert(['user_id' => $u->id, 'secret' => Crypt::encryptString($secret), 'last_counter' => $counter, 'recovery_hashes' => json_encode(array_map(fn ($c) => hash('sha256', $c), $codes))]);
            Tenant::audit($u->business_id, $u->id, 'security.factor.enabled');
        });
        $r->session()->forget('pending_factor');
        $r->session()->put('factor_user', $u->id);

        return redirect('/two-factor')->with('recovery_codes', $codes);
    }

    public function challenge(Request $r, Authenticator $auth)
    {
        $u = $this->actor($r);
        $code = trim((string) $r->input('code'));
        DB::transaction(function () use ($u, $code, $auth) {
            $q = DB::table('account_factors')->where('user_id', $u->id);
            $factor = $q->lockForUpdate()->firstOrFail();
            $counter = $auth->match(Crypt::decryptString($factor->secret), $code, $factor->last_counter);
            if ($counter !== null) {
                $q->update(['last_counter' => $counter]);

                return;
            }
            $hashes = json_decode($factor->recovery_hashes, true);
            $index = array_search(hash('sha256', $code), $hashes, true);
            if ($index === false) {
                throw ValidationException::withMessages(['code' => 'Enter an unused authenticator or recovery code.']);
            }
            unset($hashes[$index]);
            $q->update(['recovery_hashes' => json_encode(array_values($hashes))]);
        });
        $r->session()->regenerate();
        $r->session()->put('factor_user', $u->id);

        return redirect($u->role === 'admin' ? '/admin' : '/dashboard');
    }

    public function disable(Request $r)
    {
        $u = $this->actor($r);
        $r->validate(['current_password' => 'required|current_password']);
        DB::table('account_factors')->where('user_id', $u->id)->delete();
        $r->session()->forget('factor_user');
        Tenant::audit($u->business_id, $u->id, 'security.factor.disabled');

        return back()->with('status', 'Authenticator removed.');
    }
}
