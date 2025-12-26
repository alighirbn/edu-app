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
        Schema::create('employee_training_course', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')
                ->constrained('employees')
                ->onDelete('cascade');
            $table->foreignId('training_course_id')
                ->constrained('training_courses')
                ->onDelete('cascade');
            $table->date('completion_date')
                ->nullable()
                ->comment('تاريخ إتمام الدورة - يُستخدم للتحقق من الترقية');
            $table->timestamps();

            // Indexes
            $table->unique(['employee_id', 'training_course_id'], 'emp_course_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_training_course');
    }
};
