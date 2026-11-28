<?php

namespace App\Http\Controllers;

use App\Domain\Demo;
use App\Domain\Tenant;
use App\Models\Branch;
use App\Models\Business;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class SessionController
{
    public function login(Request $request): array
    {
        $input = $request->validate(['email' => ['required', 'email', 'max:254'], 'password' => ['required', 'string', 'max:128']]);
        if (! Auth::attemptWhen(['email' => Str::lower($input['email']), 'password' => $input['password'], 'active' => true, 'demo_group' => null], fn (User $user) => ! $user->business_id || Business::whereKey($user->business_id)->where('status', 'active')->exists())) {
            throw ValidationException::withMessages(['email' => 'These credentials could not be used to sign in.']);
        }
        $request->session()->regenerate();

        return ['ok' => true, 'user' => $request->user()];
    }

    public function register(Request $request): array
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $data = $request->validate(['name' => ['required', 'string', 'max:100'], 'email' => ['required', 'email', 'max:254', 'unique:users'], 'password' => ['required', 'string', 'max:128', Password::min(12)], 'business_name' => ['nullable', 'string', 'max:120']]);
        $user = DB::transaction(function () use ($data) {
            $user = new User(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password']]);
            $user->role = 'customer';
            if (! empty($data['business_name'])) {
                $business = Business::create(['name' => $data['business_name'], 'slug' => Str::uuid(), 'status' => 'active']);
                Branch::create(['business_id' => $business->id, 'name' => 'Main location', 'active' => true]);
                $user->business_id = $business->id;
                $user->role = 'owner';
            }
            $user->save();
            Tenant::audit($user->business_id, $user->id, 'account.created');

            return $user;
        });
        Auth::login($user);
        $request->session()->regenerate();
        event(new Registered($user));

        return ['ok' => true, 'user' => $user];
    }

    public function demo(Request $request, Demo $demo): array
    {
        abort_unless(config('tenth.demo'), 404);
        $data = $request->validate(['role' => ['required', Rule::in(['owner', 'manager', 'staff', 'customer', 'admin'])]]);
        $group = $request->session()->get('demo_group');
        if (! $group || ! User::where('demo_group', $group)->exists()) {
            $group = $demo->create();
        }
        $person = User::where('demo_group', $group)->where('role', $data['role'])->orderBy('id')->firstOrFail();
        Auth::login($person);
        $request->session()->regenerate();
        $request->session()->put('demo_group', $group);

        return ['ok' => true, 'user' => $person];
    }

    public function logout(Request $request): array
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return ['ok' => true];
    }
}
