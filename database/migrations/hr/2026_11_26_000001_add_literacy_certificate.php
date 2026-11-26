<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * شهادة "محو الامية": نفس تفاصيل الابتدائية (15%، تعيين 10/1، حد الترفيع 4).
 * تنضاف بالآخر (ID 11) حتى ما تتغيّر IDs الشهادات 1–10 المستعملة كـ consts بـ PromotionLimitService.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('academic_achievements')->where('academic_achievement', 'محو الامية')->exists()) {
            return;
        }

        // قاعدة فارغة (الاختبارات / تنصيب جديد): الـ seeder يزرعها، وماكو amount_types للـ foreign key
        $primary = DB::table('academic_achievements')->where('academic_achievement', 'ابتدائية')->first();
        if (!$primary) {
            return;
        }

        DB::table('academic_achievements')->insert([
            'academic_achievement' => 'محو الامية',
            'amount_type_id' => $primary->amount_type_id,
            'amount' => $primary->amount,
            'min_job_grade_id' => $primary->min_job_grade_id,
            'min_career_stage_id' => $primary->min_career_stage_id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('academic_achievements')->where('academic_achievement', 'محو الامية')->delete();
    }
};
