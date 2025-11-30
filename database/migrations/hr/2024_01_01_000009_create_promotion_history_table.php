<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promotion_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->onDelete('cascade');
            $table->integer('from_job_grade');
            $table->integer('to_job_grade');
            $table->integer('from_career_stage');
            $table->integer('to_career_stage');
            $table->decimal('old_salary', 10, 2);
            $table->decimal('new_salary', 10, 2);
            $table->date('promotion_date');
            $table->enum('promotion_type', ['regular', 'academic', 'exceptional']);
            $table->string('order_number', 100)->nullable();
            $table->date('order_date')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            
            $table->index(['employee_id', 'promotion_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promotion_history');
    }
};
