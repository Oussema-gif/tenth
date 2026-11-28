<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('account_factors', function (Blueprint $t) {
            $t->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $t->text('secret');
            $t->json('recovery_hashes');
            $t->unsignedBigInteger('last_counter');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_factors');
    }
};
