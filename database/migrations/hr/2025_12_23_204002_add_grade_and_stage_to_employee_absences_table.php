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
        Schema::table('employee_absences', function (Blueprint $table) {
            // ✅ حفظ الدرجة والمرحلة وقت الغياب
            $table->foreignId('job_grade_id_at_absence')
                ->nullable()
                ->after('employee_id')
                ->constrained('job_grade')
                ->onDelete('set null');

            $table->foreignId('career_stage_id_at_absence')
                ->nullable()
                ->after('job_grade_id_at_absence')
                ->constrained('career_stage')
                ->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employee_absences', function (Blueprint $table) {
            $table->dropForeign(['job_grade_id_at_absence']);
            $table->dropForeign(['career_stage_id_at_absence']);
            $table->dropColumn(['job_grade_id_at_absence', 'career_stage_id_at_absence']);
        });
    }
};
