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
        Schema::table('employees', function (Blueprint $table) {
            // هل الشهادة مطابقة للعنوان الوظيفي (يدخل يدوياً)
            $table->boolean('is_certificate_matching')
                ->default(true)
                ->after('academic_achievement_id')
                ->comment('هل الشهادة مطابقة للعنوان الوظيفي');

            // سنوات الخبرة/الخدمة الفعلية (يدخل يدوياً)
            $table->decimal('experience_years', 5, 2)
                ->default(0)
                ->after('is_certificate_matching')
                ->comment('سنوات الخبرة (الخدمة الفعلية)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn(['is_certificate_matching', 'experience_years']);
        });
    }
};
