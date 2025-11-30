<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_placement_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_achievement_id')->constrained('academic_achievements')->onDelete('cascade');
            $table->integer('min_job_grade');
            $table->integer('max_job_grade')->nullable();
            $table->integer('starting_career_stage')->default(1);
            $table->text('notes')->nullable();
            $table->timestamps();
            
            $table->index('academic_achievement_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_placement_rules');
    }
};
