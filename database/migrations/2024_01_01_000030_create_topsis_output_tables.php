<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('topsis_runs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained()->cascadeOnDelete();
            $t->foreignId('triggered_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('label')->nullable();
            $t->boolean('is_simulation')->default(false);
            $t->json('criteria_snapshot'); // bobot/type/code/name saat run (imutabel secara logika)
            $t->json('calculation_snapshot')->nullable(); // X,R,Y,A+/-, denominators
            $t->text('notes')->nullable();
            $t->timestamps();
        });
        Schema::create('topsis_run_results', function (Blueprint $t) {
            $t->id();
            $t->foreignId('topsis_run_id')->constrained('topsis_runs')->cascadeOnDelete();
            $t->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $t->decimal('d_plus', 12, 8);
            $t->decimal('d_minus', 12, 8);
            $t->decimal('ci', 12, 8);
            $t->unsignedInteger('rank');
            $t->timestamps();
            $t->unique(['topsis_run_id', 'candidate_id']);
        });
        Schema::create('team_formations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained()->cascadeOnDelete();
            $t->foreignId('topsis_run_id')->nullable()->constrained('topsis_runs')->nullOnDelete();
            $t->string('name');
            $t->text('notes')->nullable(); // keputusan manual pengguna
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
        Schema::create('team_formation_members', function (Blueprint $t) {
            $t->id();
            $t->foreignId('team_formation_id')->constrained('team_formations')->cascadeOnDelete();
            $t->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $t->foreignId('project_role_id')->nullable()->constrained('project_roles')->nullOnDelete();
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->unique(['team_formation_id', 'candidate_id']);
        });
        Schema::create('activity_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action');
            $t->string('subject_type')->nullable();
            $t->unsignedBigInteger('subject_id')->nullable();
            $t->json('meta')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('team_formation_members');
        Schema::dropIfExists('team_formations');
        Schema::dropIfExists('topsis_run_results');
        Schema::dropIfExists('topsis_runs');
    }
};
