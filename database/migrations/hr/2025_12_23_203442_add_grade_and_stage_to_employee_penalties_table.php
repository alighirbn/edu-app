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
        Schema::table('employee_penalties', function (Blueprint $table) {
            // ✅ حفظ الدرجة والمرحلة وقت العقوبة
            $table->foreignId('job_grade_id_at_penalty')
                ->nullable()
                ->after('penalty_type_id')
                ->constrained('job_grade')
                ->onDelete('set null');

            $table->foreignId('career_stage_id_at_penalty')
                ->nullable()
                ->after('job_grade_id_at_penalty')
                ->constrained('career_stage')
                ->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employee_penalties', function (Blueprint $table) {
            $table->dropForeign(['job_grade_id_at_penalty']);
            $table->dropForeign(['career_stage_id_at_penalty']);
            $table->dropColumn(['job_grade_id_at_penalty', 'career_stage_id_at_penalty']);
        });
    }
};
