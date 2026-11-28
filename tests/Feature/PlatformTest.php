<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PlatformTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, ?int $business = null): User
    {
        $u = User::factory()->create();
        $u->forceFill(['role' => $role, 'business_id' => $business])->save();

        return $u->refresh();
    }

    public function test_platform_routes_are_guarded_and_plan_changes_audited(): void
    {
        $b = Business::create(['name' => 'Sample', 'slug' => 'sample']);
        $owner = $this->user('owner', $b->id);
        $this->actingAs($owner)->get('/admin')->assertForbidden();
        $this->get('/subscription')->assertOk()->assertSee('Free plan');
        $admin = $this->user('admin');
        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->get('/admin/business/'.$b->id)->assertOk();
        $this->post('/admin/business/'.$b->id.'/subscription', ['plan_id' => 2, 'interval' => 'annual', 'status' => 'active', 'grace_days' => 2])->assertRedirect();
        $this->assertDatabaseHas('audit_logs', ['action' => 'subscription.updated', 'business_id' => $b->id]);
        $this->actingAs($owner)->get('/subscription')->assertSee('Starter plan');
    }

    public function test_manual_payment_is_scoped_and_reference_cannot_be_reused(): void
    {
        $b = Business::create(['name' => 'Shop', 'slug' => 'shop']);
        $admin = $this->user('admin');
        $data = ['amount_minor' => 2800, 'currency' => 'USD', 'received_on' => today()->toDateString(), 'reference' => 'paper-11'];
        $this->actingAs($admin)->post("/admin/business/{$b->id}/payment", $data)->assertSessionHasNoErrors();
        $this->post("/admin/business/{$b->id}/payment", $data)->assertSessionHasErrors('reference');
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_owner_can_invite_only_to_own_active_branch(): void
    {
        Mail::fake();
        $b = Business::create(['name' => 'A', 'slug' => 'a']);
        $other = Business::create(['name' => 'B', 'slug' => 'b']);
        $foreign = DB::table('branches')->insertGetId(['name' => 'Elsewhere', 'business_id' => $other->id]);
        $local = DB::table('branches')->insertGetId(['name' => 'Here', 'business_id' => $b->id]);
        $this->actingAs($this->user('owner', $b->id))->get('/team')->assertOk();
        $data = ['role' => 'manager', 'email' => 'new@example.test'];
        $this->post('/team/invite', $data + ['branch_id' => $foreign])->assertSessionHasErrors('branch_id');
        $this->post('/team/invite', $data + ['branch_id' => $local])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('staff_invitations', ['business_id' => $b->id, 'email' => 'new@example.test']);
    }

    public function test_demo_operator_cannot_view_private_business_or_mutate_plans(): void
    {
        config(['tenth.demo' => true]);
        $admin = $this->user('admin');
        $admin->forceFill(['demo_group' => fake()->uuid()])->save();
        $b = Business::create(['name' => 'Private', 'slug' => 'private']);
        $this->actingAs($admin)->get('/admin/businesses')->assertOk()->assertDontSee('Private');
        $this->get('/admin/business/'.$b->id)->assertNotFound();
        $this->post('/admin/plans/1', [])->assertForbidden();
    }
}
