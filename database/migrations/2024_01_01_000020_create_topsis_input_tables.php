<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('criteria', function (Blueprint $t) {
            $t->id();
            $t->string('code', 10)->unique();
            $t->string('name');
            $t->enum('type', ['benefit', 'cost'])->default('benefit');
            $t->decimal('default_weight', 8, 4);
            $t->unsignedInteger('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
        Schema::create('project_criterias', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained()->cascadeOnDelete();
            $t->foreignId('criteria_id')->constrained('criteria')->cascadeOnDelete();
            $t->decimal('weight', 8, 4);
            $t->enum('type', ['benefit', 'cost'])->default('benefit');
            $t->unsignedInteger('version')->default(1);
            $t->timestamps();
            $t->unique(['project_id', 'criteria_id', 'version']);
        });
        Schema::create('assessments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained()->cascadeOnDelete();
            $t->foreignId('candidate_id')->constrained()->cascadeOnDelete();
            $t->foreignId('criteria_id')->constrained('criteria')->cascadeOnDelete();
            $t->unsignedTinyInteger('score'); // skala 1-5
            $t->foreignId('assessor_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->unique(['project_id', 'candidate_id', 'criteria_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessments');
        Schema::dropIfExists('project_criteria');
        Schema::dropIfExists('criteria');
    }
};
