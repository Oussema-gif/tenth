<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Authenticator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuthenticatorTest extends TestCase
{
    use RefreshDatabase;

    public function test_rfc_6238_sha1_vector_in_six_digit_mode(): void
    {
        $this->assertSame('287082', (new Authenticator)->code('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', 1));
    }

    public function test_operator_session_requires_second_factor_and_recovery_code_is_single_use(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $admin->refresh();
        DB::table('account_factors')->insert(['user_id' => $admin->id, 'secret' => Crypt::encryptString((new Authenticator)->secret()), 'last_counter' => 0, 'recovery_hashes' => json_encode([hash('sha256', 'one-use-code')])]);
        $this->actingAs($admin)->get('/admin')->assertRedirect('/two-factor/challenge');
        $this->getJson('/api/state')->assertForbidden();
        $this->post('/two-factor/challenge', ['code' => 'one-use-code'])->assertRedirect('/admin');
        $this->get('/admin')->assertOk();
        $this->app['session.store']->forget('factor_user');
        $this->post('/two-factor/challenge', ['code' => 'one-use-code'])->assertSessionHasErrors('code');
    }
}
