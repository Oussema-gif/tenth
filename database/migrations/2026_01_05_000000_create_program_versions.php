<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('program_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('version');
            $table->json('configuration');
            $table->timestamp('created_at');
            $table->unique(['program_id', 'version']);
        });
        DB::table('programs')->orderBy('id')->chunkById(100, function ($programs) {
            DB::table('program_versions')->insert($programs->map(function ($program) {
                $configuration = (array) $program;
                unset($configuration['id'], $configuration['created_at'], $configuration['updated_at']);

                return ['program_id' => $program->id, 'user_id' => null, 'version' => 1,
                    'configuration' => json_encode($configuration, JSON_THROW_ON_ERROR), 'created_at' => now()];
            })->all());
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('program_versions');
    }
};
