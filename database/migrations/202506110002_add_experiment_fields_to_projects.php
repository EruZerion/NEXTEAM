<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->string('experiment_type', 50)->nullable(); // baseline, weight_variation, candidate_variation, assessment_variation, special_case, large_scale
            $table->boolean('is_baseline')->default(false);
            $table->boolean('is_protected')->default(false); // protected from delete/modify
            $table->unsignedInteger('parent_experiment_id')->nullable(); // for duplicates
            $table->json('experiment_config')->nullable(); // for experiment metadata
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn('experiment_type');
            $table->dropColumn('is_baseline');
            $table->dropColumn('is_protected');
            $table->dropColumn('parent_experiment_id');
            $table->dropColumn('experiment_config');
        });
    }
};
