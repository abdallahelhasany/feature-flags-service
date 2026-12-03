<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feature_flags', function (Blueprint $table) {
            $table->id();
            $table->string('key', 64)->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('enabled')->default(false);
            $table->boolean('kill_switch')->default(false);
            $table->decimal('rollout_percentage', 5, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('flag_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('feature_flag_id')->constrained()->cascadeOnDelete();
            $table->string('type', 10);
            $table->unsignedBigInteger('target_id');
            $table->boolean('value');
            $table->timestamps();

            $table->unique(['feature_flag_id', 'type', 'target_id']);
        });

        Schema::create('flag_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('feature_flag_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('attribute', 40);
            $table->string('operator', 20);
            $table->string('value');
            $table->boolean('serve');
            $table->timestamps();

            $table->index(['feature_flag_id', 'position']);
        });

        Schema::create('flag_audits', function (Blueprint $table) {
            $table->id();
            $table->string('flag_key', 64)->index();
            $table->string('action', 30);
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_name');
            $table->string('summary');
            $table->json('before')->nullable();
            $table->json('after')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flag_audits');
        Schema::dropIfExists('flag_rules');
        Schema::dropIfExists('flag_targets');
        Schema::dropIfExists('feature_flags');
    }
};
