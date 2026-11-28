<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_plans', function (Blueprint $t) {
            $t->id();
            $t->string('slug')->unique();
            $t->string('name');
            $t->unsignedInteger('customer_limit')->nullable();
            $t->unsignedInteger('program_limit')->nullable();
            $t->unsignedInteger('branch_limit')->nullable();
            $t->unsignedInteger('monthly_price')->default(0);
            $t->unsignedInteger('annual_price')->default(0);
            $t->unsignedSmallInteger('trial_days')->default(0);
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
        foreach ([['Free', 50, 1, 1, 0, 0], ['Starter', 1000, 5, 2, 1900, 19000], ['Pro', null, null, null, 4900, 49000]] as [$name,$customers,$programs,$branches,$monthly,$annual]) {
            DB::table('subscription_plans')->insert([
                'slug' => strtolower($name), 'name' => $name, 'customer_limit' => $customers, 'program_limit' => $programs,
                'branch_limit' => $branches, 'monthly_price' => $monthly, 'annual_price' => $annual,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        Schema::create('subscriptions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->unique()->constrained();
            $t->foreignId('plan_id')->constrained('subscription_plans');
            $t->string('status')->default('active');
            $t->string('interval')->default('monthly');
            $t->date('renews_at')->nullable();
            $t->unsignedSmallInteger('grace_days')->default(7);
            $t->timestamps();
        });
        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->unsignedBigInteger('amount_minor');
            $t->char('currency', 3);
            $t->string('reference', 100);
            $t->date('received_on');
            $t->timestamp('created_at');
            $t->unique(['business_id', 'reference']);
        });
        Schema::create('platform_settings', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->text('value');
        });
    }

    public function down(): void
    {
        foreach (['platform_settings', 'payments', 'subscriptions', 'subscription_plans'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
