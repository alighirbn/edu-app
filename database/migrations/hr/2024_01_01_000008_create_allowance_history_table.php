<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('allowance_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->onDelete('cascade');
            $table->integer('from_career_stage');
            $table->integer('to_career_stage');
            $table->integer('job_grade_id');
            $table->decimal('old_salary', 10, 2);
            $table->decimal('new_salary', 10, 2);
            $table->date('allowance_date');
            $table->date('effective_date');
            $table->text('notes')->nullable();
            $table->timestamps();
            
            $table->index(['employee_id', 'allowance_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('allowance_history');
    }
};
