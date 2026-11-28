<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('programs', fn (Blueprint $t) => $t->boolean('catalog_points')->default(false));
        Schema::create('reward_options', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->constrained();
            $t->foreignId('program_id')->constrained();
            $t->string('name');
            $t->string('kind');
            $t->unsignedInteger('value')->nullable();
            $t->unsignedInteger('points');
            $t->unsignedInteger('member_limit')->nullable();
            $t->unsignedInteger('total_limit')->nullable();
            $t->unsignedInteger('valid_days')->nullable();
            $t->date('starts_at')->nullable();
            $t->date('ends_at')->nullable();
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
        Schema::table('earned_rewards', function (Blueprint $t) {
            $t->foreignId('reward_option_id')->nullable()->constrained();
            $t->string('kind')->default('custom');
            $t->unsignedInteger('value')->nullable();
            $t->char('currency', 3)->nullable();
            $t->timestamp('reminded_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('earned_rewards', function (Blueprint $t) {
            $t->dropConstrainedForeignId('reward_option_id');
            $t->dropColumn(['kind', 'value', 'currency', 'reminded_at']);
        });
        Schema::dropIfExists('reward_options');
        Schema::table('programs', fn (Blueprint $t) => $t->dropColumn('catalog_points'));
    }
};
