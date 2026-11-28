<?php

namespace Tests\Feature;

use App\Domain\Loyalty;
use App\Jobs\SendProgramAnnouncement;
use App\Models\Branch;
use App\Models\Business;
use App\Models\EarnedReward;
use App\Models\Membership;
use App\Models\Program;
use App\Models\User;
use App\Notifications\CardUpdate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

class LoyaltyTest extends TestCase
{
    use RefreshDatabase;

    private Business $shop;

    private Branch $branch;

    private User $owner;

    private User $customer;

    private Program $program;

    private Membership $card;

    protected function setUp(): void
    {
        parent::setUp();
        $this->shop = Business::create(['name' => 'First shop', 'slug' => Str::uuid(), 'status' => 'active']);
        $this->branch = Branch::create(['name' => 'First branch', 'business_id' => $this->shop->id]);
        $this->owner = User::factory()->create(['role' => 'owner', 'business_id' => $this->shop->id]);
        $this->customer = User::factory()->create(['role' => 'customer']);
        $this->program = Program::create(['business_id' => $this->shop->id, 'public_id' => Str::uuid(), 'name' => 'Coffee club', 'type' => 'stamps', 'target' => 3, 'max_award' => 6, 'reward' => 'A pastry', 'status' => 'active']);
        $this->card = app(Loyalty::class)->join($this->customer, $this->program->public_id);
    }

    private function award(array $overrides = [])
    {
        return $this->actingAs($this->owner)->postJson('/api/award', $overrides + ['membership_id' => $this->card->id, 'branch_id' => $this->branch->id, 'amount' => 3, 'idempotency_key' => (string) Str::uuid()]);
    }

    private function secondShop(): array
    {
        $other = Business::create(['name' => 'Other shop', 'slug' => Str::uuid(), 'status' => 'active']);
        $branch = Branch::create(['business_id' => $other->id, 'name' => 'Other branch']);

        return [User::factory()->create(['role' => 'owner', 'business_id' => $other->id]), $branch];
    }

    public function test_repeat_enrollment_is_idempotent_and_grants_no_balance(): void
    {
        $this->actingAs($this->customer)->postJson('/api/enroll/'.$this->program->public_id)->assertOk()->assertJsonPath('membership.id', $this->card->id);
        $this->assertDatabaseCount('memberships', 1);
        $this->assertDatabaseCount('loyalty_transactions', 0);
    }

    public function test_multiple_cycles_and_duplicate_request_issue_each_reward_once(): void
    {
        $data = ['idempotency_key' => 'visit_123', 'amount' => 6];
        $this->award($data)->assertOk()->assertJsonPath('rewards_issued', 2)->assertJsonPath('balance', 0);
        $this->award($data)->assertOk()->assertJsonPath('replayed', true);
        $this->award(['amount' => 2, 'idempotency_key' => 'visit_123'])->assertConflict();
        $this->assertDatabaseCount('earned_rewards', 2);
        $this->assertDatabaseCount('loyalty_transactions', 3);
    }

    public function test_negative_and_excess_grants_are_rejected(): void
    {
        $this->award(['amount' => -1])->assertUnprocessable();
        $this->award(['amount' => 7])->assertUnprocessable();
        $this->assertDatabaseCount('loyalty_transactions', 0);
    }

    public function test_redeem_checks_customer_token_owner_tenant_replay_and_ledger(): void
    {
        $this->award()->assertOk();
        $reward = EarnedReward::firstOrFail();
        $this->actingAs(User::factory()->create())->postJson('/api/rewards/'.$reward->id.'/token')->assertNotFound();
        $token = $this->actingAs($this->customer)->postJson('/api/rewards/'.$reward->id.'/token')->assertOk()->json('token');
        [$other,$branch] = $this->secondShop();
        $this->actingAs($other)->postJson('/api/redeem', ['token' => $token, 'branch_id' => $branch->id, 'idempotency_key' => 'outside_1'])->assertUnprocessable();
        $input = ['token' => $token, 'branch_id' => $this->branch->id, 'idempotency_key' => 'redeem_001'];
        $this->actingAs($this->owner)->postJson('/api/redeem', $input)->assertOk();
        $this->postJson('/api/redeem', $input)->assertOk()->assertJsonPath('replayed', true);
        $this->postJson('/api/redeem', ['idempotency_key' => 'redeem_002'] + $input)->assertUnprocessable();
        $this->assertEquals(1, DB::table('loyalty_transactions')->where('type', 'reward_redeemed')->count());
    }

    public function test_old_and_expired_codes_cannot_redeem(): void
    {
        $this->award()->assertOk();
        $path = '/api/rewards/'.EarnedReward::firstOrFail()->id.'/token';
        $first = $this->actingAs($this->customer)->postJson($path)->json('token');
        $second = $this->postJson($path)->json('token');
        $this->actingAs($this->owner)->postJson('/api/redeem', ['token' => $first, 'branch_id' => $this->branch->id, 'idempotency_key' => 'old_token'])->assertUnprocessable();
        $this->travel(4)->minutes();
        $this->postJson('/api/redeem', ['token' => $second, 'branch_id' => $this->branch->id, 'idempotency_key' => 'old_token2'])->assertUnprocessable();
        $this->assertNull(EarnedReward::first()->redeemed_at);
    }

    public function test_cross_tenant_queries_grants_exports_and_edits_exclude_other_shop(): void
    {
        [$other,$branch] = $this->secondShop();
        $this->actingAs($other)->getJson('/api/state')->assertOk()->assertJsonCount(0, 'programs')->assertJsonCount(0, 'customers');
        $this->postJson('/api/lookup', ['code' => $this->card->code])->assertNotFound();
        $this->postJson('/api/award', ['membership_id' => $this->card->id, 'branch_id' => $branch->id, 'amount' => 1, 'idempotency_key' => 'another_shop'])->assertNotFound();
        $this->patchJson('/api/programs/'.$this->program->id, ['name' => 'Foreign'])->assertNotFound();
        $this->assertStringNotContainsString($this->customer->email, $this->get('/api/customers/export')->assertOk()->streamedContent());
    }

    public function test_branch_restrictions_and_staff_least_privilege(): void
    {
        $other = Branch::create(['business_id' => $this->shop->id, 'name' => 'Other']);
        $staff = User::factory()->create(['role' => 'staff', 'branch_id' => $other->id, 'business_id' => $this->shop->id]);
        $this->actingAs($staff)->getJson('/api/state')->assertJsonCount(0, 'customers')->assertJsonCount(1, 'branches');
        $this->postJson('/api/award', ['membership_id' => $this->card->id, 'branch_id' => $this->branch->id, 'amount' => 1, 'idempotency_key' => 'wrong_branch'])->assertForbidden();
        $this->program->update(['eligible_branches' => [$this->branch->id]]);
        $this->postJson('/api/lookup', ['code' => $this->card->code])->assertForbidden();
        $this->patchJson('/api/programs/'.$this->program->id, ['name' => 'Staff edit'])->assertForbidden();
        $this->getJson('/api/customers/export')->assertForbidden();
    }

    public function test_fixed_and_purchase_based_points_are_computed_on_server(): void
    {
        $this->program->update(['type' => 'points', 'points_per_purchase' => 2]);
        $this->award(['amount' => 999])->assertOk()->assertJsonPath('balance', 2);
        $this->program->update(['minor_units_per_point' => 150]);
        $this->award(['purchase_minor' => 449, 'amount' => 888])->assertOk()->assertJsonPath('rewards_issued', 1)->assertJsonPath('balance', 1);
        $this->award(['purchase_minor' => 130])->assertUnprocessable();
    }

    public function test_rule_changes_preserve_existing_target_and_reward(): void
    {
        $this->actingAs($this->owner)->patchJson('/api/programs/'.$this->program->id, ['target' => 20, 'reward' => 'New reward'])->assertOk();
        $this->award()->assertOk()->assertJsonPath('rewards_issued', 1);
        $this->assertSame('A pastry', EarnedReward::first()->name);
        $this->assertDatabaseHas('program_versions', ['program_id' => $this->program->id, 'version' => 1]);
        $this->patchJson('/api/programs/'.$this->program->id, ['type' => 'points'])->assertUnprocessable();
    }

    public function test_interval_and_expiration_create_a_compensating_ledger_entry(): void
    {
        $this->program->update(['min_interval' => 600, 'balance_days' => 1, 'reward_days' => 1]);
        $this->award(['amount' => 1])->assertOk();
        $this->award(['amount' => 1])->assertUnprocessable();
        $this->travel(2)->days();
        $this->artisan('tenth:expire')->assertSuccessful();
        $this->assertEquals(0, $this->card->fresh()->balance);
        $this->assertDatabaseHas('loyalty_transactions', ['type' => 'expiration', 'amount' => -1]);
        $this->award()->assertOk();
        $this->travel(2)->days();
        $this->actingAs($this->customer)->postJson('/api/rewards/'.EarnedReward::first()->id.'/token')->assertUnprocessable();
    }

    public function test_reversal_records_a_compensating_entry_and_voids_issued_reward(): void
    {
        $id = $this->award()->assertOk()->json('transaction_id');
        $data = ['branch_id' => $this->branch->id, 'idempotency_key' => 'reverse_1'];
        $this->postJson("/api/transactions/$id/reverse", $data)->assertUnprocessable();
        $this->postJson("/api/transactions/$id/reverse", $data + ['reason' => 'Duplicate paper receipt'])->assertOk();
        $this->postJson("/api/transactions/$id/reverse", $data + ['reason' => 'Duplicate paper receipt'])->assertOk()->assertJsonPath('replayed', true);
        $this->assertNotNull(EarnedReward::first()->voided_at);
        $this->assertDatabaseCount('loyalty_transactions', 3);
        $this->assertDatabaseHas('loyalty_transactions', ['type' => 'stamp_awarded', 'amount' => 3]);
    }

    public function test_plan_quotas_and_inactive_programs(): void
    {
        $this->actingAs($this->owner)->postJson('/api/programs', ['name' => 'Second', 'type' => 'stamps', 'target' => 10, 'reward' => 'Tea'])->assertUnprocessable();
        $this->postJson('/api/branches', ['name' => 'Second'])->assertUnprocessable();
        $this->program->update(['status' => 'archived']);
        $this->award()->assertUnprocessable();
        $this->actingAs(User::factory()->create())->postJson('/api/enroll/'.$this->program->public_id)->assertUnprocessable();
    }

    public function test_adjustments_require_reason_and_cannot_overdraw(): void
    {
        $this->award(['amount' => 2])->assertOk();
        $data = ['amount' => -1, 'branch_id' => $this->branch->id, 'membership_id' => $this->card->id, 'idempotency_key' => 'adjustment1'];
        $this->postJson('/api/adjust', $data)->assertUnprocessable();
        $this->postJson('/api/adjust', $data + ['reason' => 'Paper card correction'])->assertOk()->assertJsonPath('balance', 1);
        $this->postJson('/api/adjust', ['amount' => -2, 'idempotency_key' => 'adjustment2', 'reason' => 'Correction'] + $data)->assertUnprocessable();
    }

    public function test_metrics_filter_dates_and_use_real_ledger_counts(): void
    {
        $this->award(['amount' => 1])->assertOk();
        $this->award(['amount' => 2])->assertOk();
        $this->getJson('/api/state')->assertOk()->assertJsonPath('metrics.stamps_awarded', 3)->assertJsonPath('metrics.rewards_issued', 1)->assertJsonPath('metrics.returning_rate', 100);
        $this->getJson('/api/state?from=2020-01-01&to=2020-02-01')->assertJsonPath('metrics.stamps_awarded', 0);
    }

    public function test_registration_login_logout_and_account_export(): void
    {
        Notification::fake();
        $credentials = ['email' => 'new@example.invalid', 'password' => 'test-only-long-pass'];
        $this->postJson('/api/register', $credentials + ['name' => 'New owner', 'business_name' => 'New Cafe'])->assertOk()->assertJsonPath('user.role', 'owner');
        $this->getJson('/api/state')->assertOk()->assertJsonCount(1, 'branches')->assertJsonPath('business.name', 'New Cafe');
        $this->postJson('/api/logout')->assertOk();
        $this->getJson('/api/state')->assertUnauthorized();
        $this->postJson('/api/login', ['password' => 'incorrect'] + $credentials)->assertUnprocessable();
        $this->postJson('/api/login', $credentials)->assertOk();
        $this->actingAs($this->customer)->getJson('/api/account/export')->assertOk()->assertJsonPath('user.email', $this->customer->email);
    }

    public function test_demo_is_off_by_default_and_private_to_session(): void
    {
        config(['tenth.demo' => false]);
        $this->postJson('/api/demo', ['role' => 'owner'])->assertNotFound();
        config(['tenth.demo' => true]);
        $owner = $this->postJson('/api/demo', ['role' => 'owner'])->assertOk()->json('user.id');
        $business = $this->getJson('/api/state')->assertOk()->json('business.id');
        $this->postJson('/api/demo', ['role' => 'customer'])->assertOk();
        $this->getJson('/api/state')->assertJsonCount(5, 'cards');
        $this->postJson('/api/logout')->assertOk();
        $this->postJson('/api/demo', ['role' => 'owner'])->assertOk();
        $this->assertNotEquals($business, $this->getJson('/api/state')->json('business.id'));
        $this->assertNotEquals($owner, auth()->id());
    }

    public function test_points_catalog_spend_is_idempotent_and_applies_member_limit(): void
    {
        $program = Program::create([
            'business_id' => $this->shop->id, 'public_id' => Str::uuid(), 'name' => 'Points club',
            'type' => 'points', 'target' => 10, 'reward' => 'Pastry', 'status' => 'active', 'points_per_purchase' => 10,
        ]);
        $card = app(Loyalty::class)->join($this->customer, $program->public_id);
        $this->actingAs($this->owner)->post('/catalog/options', [
            'program_id' => $program->id, 'name' => 'Weekend pastry', 'kind' => 'free_product',
            'points' => 3, 'member_limit' => 1, 'active' => 1,
        ])->assertRedirect();
        $option = DB::table('reward_options')->where('program_id', $program->id)->value('id');
        $this->assertNotNull($option);
        $this->post('/catalog/programs/'.$program->id.'/enable')->assertRedirect();
        $this->award(['membership_id' => $card->id])->assertOk()->assertJsonPath('balance', 10);
        $this->actingAs($this->customer)->postJson('/wallet/catalog/'.$option.'/exchange', ['idempotency_key' => 'catalog-first'])->assertOk()->assertJsonPath('balance', 7);
        $this->postJson('/wallet/catalog/'.$option.'/exchange', ['idempotency_key' => 'catalog-first'])->assertOk()->assertJsonPath('replayed', true);
        $this->postJson('/wallet/catalog/'.$option.'/exchange', ['idempotency_key' => 'catalog-second'])->assertUnprocessable();
        $this->assertDatabaseHas('loyalty_transactions', ['program_id' => $program->id, 'type' => 'points_redeemed', 'amount' => -3]);
        $this->assertSame(7, $card->refresh()->balance);
    }

    public function test_announcement_limits_delivery_to_opted_in_program_members(): void
    {
        $this->customer->forceFill(['preferences' => ['marketing' => true]])->save();
        $unsubscribed = User::factory()->create(['role' => 'customer']);
        app(Loyalty::class)->join($unsubscribed, $this->program->public_id);
        Notification::fake();
        (new SendProgramAnnouncement($this->shop->id, $this->program->id, 'Opening hours', 'See you Sunday.'))->handle();
        Notification::assertSentTo($this->customer, CardUpdate::class);
        Notification::assertNotSentTo($unsubscribed, CardUpdate::class);
    }

    public function test_expiring_reward_is_queued_for_reminder_once(): void
    {
        $this->award()->assertOk();
        EarnedReward::where('membership_id', $this->card->id)->update(['expires_at' => now()->addDay()]);
        $this->artisan('tenth:remind')->assertSuccessful();
        $reward = EarnedReward::where('membership_id', $this->card->id)->firstOrFail();
        $this->assertNotNull($reward->reminded_at ?? DB::table('earned_rewards')->where('id', $reward->id)->value('reminded_at'));
        $firstReminder = DB::table('earned_rewards')->where('id', $reward->id)->value('reminded_at');
        $this->travel(1)->hours();
        $this->artisan('tenth:remind')->assertSuccessful();
        $this->assertSame($firstReminder, DB::table('earned_rewards')->where('id', $reward->id)->value('reminded_at'));
    }
}
