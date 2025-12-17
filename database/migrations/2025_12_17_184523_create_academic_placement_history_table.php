<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('academic_placement_history', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_id');
            $table->unsignedBigInteger('from_job_grade')->nullable();
            $table->unsignedBigInteger('to_job_grade');
            $table->unsignedBigInteger('from_career_stage')->nullable();
            $table->unsignedBigInteger('to_career_stage');
            $table->unsignedBigInteger('from_job_title')->nullable();
            $table->unsignedBigInteger('to_job_title')->nullable();
            $table->decimal('old_salary', 15, 2)->nullable();
            $table->decimal('new_salary', 15, 2);
            $table->unsignedBigInteger('academic_achievement_id');
            $table->date('graduation_date');
            $table->date('execution_date');
            $table->unsignedBigInteger('academic_placement_order_id')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            // Indexes
            $table->index('employee_id');
            $table->index('graduation_date');
            $table->index('execution_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('academic_placement_history');
    }
};
