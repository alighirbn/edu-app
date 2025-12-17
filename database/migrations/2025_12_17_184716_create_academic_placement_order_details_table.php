<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_placement_order_details', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('academic_placement_order_id');
            $table->unsignedBigInteger('employee_id');

            // البيانات القديمة
            $table->unsignedBigInteger('from_job_grade')->nullable();
            $table->unsignedBigInteger('from_career_stage')->nullable();
            $table->unsignedBigInteger('from_job_title')->nullable();
            $table->unsignedBigInteger('old_academic_achievement_id')->nullable();
            $table->decimal('old_salary', 15, 2);

            // البيانات الجديدة
            $table->unsignedBigInteger('to_job_grade');
            $table->unsignedBigInteger('to_career_stage');
            $table->unsignedBigInteger('to_job_title')->nullable();
            $table->unsignedBigInteger('academic_achievement_id');
            $table->decimal('new_salary', 15, 2);

            // التواريخ
            $table->date('graduation_date');
            $table->date('eligibility_date')->nullable();

            $table->text('notes')->nullable();
            $table->timestamps();

            // Indexes (بأسماء قصيرة)
            $table->index(
                'academic_placement_order_id',
                'apo_details_order_id_idx'
            );

            $table->index(
                'employee_id',
                'apo_details_employee_id_idx'
            );

            $table->index(
                'graduation_date',
                'apo_details_grad_date_idx'
            );

            // Foreign Key
            $table->foreign(
                'academic_placement_order_id',
                'apo_details_order_fk'
            )
            ->references('id')
            ->on('academic_placement_orders')
            ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_placement_order_details');
    }
};
