<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('businesses', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('category')->nullable();
            $t->string('status')->default('active');
            $t->json('settings')->nullable();
            $t->uuid('demo_group')->nullable()->index();
            $t->timestamps();
        });
        Schema::create('branches', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->constrained();
            $t->string('name');
            $t->string('address')->nullable();
            $t->string('contact')->nullable();
            $t->string('opening_hours')->nullable();
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
        Schema::table('users', function (Blueprint $t) {
            $t->string('role')->default('customer');
            $t->foreignId('business_id')->nullable()->constrained();
            $t->foreignId('branch_id')->nullable()->constrained();
            $t->boolean('active')->default(true);
            $t->uuid('demo_group')->nullable()->index();
            $t->json('preferences')->nullable();
        });
        Schema::create('programs', function (Blueprint $t) {
            $t->id();
            $t->uuid('public_id')->unique();
            $t->foreignId('business_id')->constrained();
            $t->string('name');
            $t->string('type');
            $t->unsignedInteger('target');
            $t->string('reward');
            $t->string('template')->default('Neighborhood Coffee');
            $t->json('design')->nullable();
            $t->text('description')->nullable();
            $t->string('status')->default('draft');
            $t->date('starts_at')->nullable();
            $t->date('ends_at')->nullable();
            $t->unsignedSmallInteger('max_award')->default(1);
            $t->unsignedInteger('min_interval')->default(0);
            $t->unsignedInteger('reward_days')->nullable();
            $t->unsignedInteger('balance_days')->nullable();
            $t->unsignedInteger('points_per_purchase')->default(1);
            $t->unsignedInteger('minor_units_per_point')->nullable();
            $t->json('eligible_branches')->nullable();
            $t->timestamps();
            $t->index(['business_id', 'status']);
        });
        Schema::create('memberships', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->constrained();
            $t->foreignId('program_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->string('code', 40)->unique();
            $t->unsignedInteger('balance')->default(0);
            $t->unsignedInteger('target');
            $t->string('reward');
            $t->timestamp('last_award_at')->nullable();
            $t->timestamp('balance_expires_at')->nullable()->index();
            $t->timestamps();
            $t->unique(['user_id', 'program_id']);
            $t->index(['business_id', 'created_at']);
        });
        Schema::create('earned_rewards', function (Blueprint $t) {
            $t->id();
            $t->foreignId('membership_id')->constrained();
            $t->string('name');
            $t->timestamp('expires_at')->nullable();
            $t->timestamp('redeemed_at')->nullable();
            $t->timestamp('voided_at')->nullable();
            $t->timestamps();
        });
        Schema::create('reward_tokens', function (Blueprint $t) {
            $t->id();
            $t->foreignId('earned_reward_id')->constrained();
            $t->string('digest', 64)->unique();
            $t->timestamp('expires_at');
            $t->timestamp('used_at')->nullable();
        });
        Schema::create('loyalty_transactions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->constrained();
            $t->foreignId('membership_id')->constrained();
            $t->foreignId('program_id')->constrained();
            $t->foreignId('branch_id')->nullable()->constrained();
            $t->foreignId('user_id')->nullable()->constrained();
            $t->foreignId('earned_reward_id')->nullable()->constrained();
            $t->foreignId('reference_id')->nullable()->constrained('loyalty_transactions');
            $t->string('type');
            $t->integer('amount')->default(0);
            $t->string('reason')->nullable();
            $t->string('idempotency_key', 100)->nullable();
            $t->string('fingerprint', 64)->nullable();
            $t->timestamp('created_at')->index();
            $t->unique(['business_id', 'idempotency_key']);
            $t->index(['business_id', 'type', 'created_at'], 'ledger_metric_index');
        });
        Schema::create('staff_invitations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->constrained();
            $t->foreignId('branch_id')->nullable()->constrained();
            $t->string('role');
            $t->string('email');
            $t->string('digest', 64)->unique();
            $t->timestamp('expires_at');
            $t->timestamp('accepted_at')->nullable();
            $t->timestamps();
        });
        Schema::create('notifications', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('type');
            $t->morphs('notifiable');
            $t->text('data');
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
        });
        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->nullable()->constrained();
            $t->foreignId('user_id')->nullable()->constrained();
            $t->string('action');
            $t->json('details')->nullable();
            $t->timestamp('created_at')->index();
        });
    }

    public function down(): void
    {
        foreach (['audit_logs', 'notifications', 'staff_invitations', 'loyalty_transactions', 'reward_tokens', 'earned_rewards', 'memberships', 'programs'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', function (Blueprint $t) {
            $t->dropConstrainedForeignId('branch_id');
            $t->dropConstrainedForeignId('business_id');
            $t->dropColumn(['role', 'active', 'demo_group', 'preferences']);
        });
        Schema::dropIfExists('branches');
        Schema::dropIfExists('businesses');
    }
};
