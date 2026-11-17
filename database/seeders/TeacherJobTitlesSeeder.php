<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * مسارا "معلم" (دبلوم) و"معلم جامعي" (بكالوريوس) للمدارس الابتدائية.
 *
 * الدرجات: خامس=8، رابع=7، ثالث=6، ثاني=5، أول=4، أقدم=3
 * (رابع..أقدم مؤكدة من بيانات الموظفين الحقيقية؛ خامس=8 مستنتجة من التسلسل)
 * ما بعد "أقدم" (الدرجة 2 و1) غير معرّف بعد، فالمسار ينتهي عند أقدم.
 *
 * آمن للتكرار: ما ينشئ شي موجود.
 * التشغيل: php artisan db:seed --class=TeacherJobTitlesSeeder
 */
class TeacherJobTitlesSeeder extends Seeder
{
    private const RANKS = [
        8 => 'خامس',
        7 => 'رابع',
        6 => 'ثالث',
        5 => 'ثاني',
        4 => 'أول',
        3 => 'أقدم',
    ];

    private const TRACKS = [
        'معلم' => 'Primary Teacher (Diploma)',
        'معلم جامعي' => 'Primary Teacher (Bachelor)',
    ];

    public function run(): void
    {
        DB::transaction(function () {
            $sortOrder = (int) DB::table('job_categories')->max('sort_order');

            foreach (self::TRACKS as $track => $trackEn) {
                $categoryId = DB::table('job_categories')->where('category_name', $track)->value('id')
                    ?? DB::table('job_categories')->insertGetId([
                        'category_name' => $track,
                        'category_name_en' => $trackEn,
                        'sort_order' => ++$sortOrder,
                        'is_active' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                // العناوين من الأدنى للأعلى، وكل واحد يشير للي بعده
                $titleIds = [];
                foreach (self::RANKS as $grade => $rank) {
                    $name = "{$track} {$rank}";
                    $titleIds[$grade] = DB::table('job_title')->where('job_title', $name)->where('job_grade_id', $grade)->value('id')
                        ?? DB::table('job_title')->insertGetId([
                            'job_title' => $name,
                            'job_category_id' => $categoryId,
                            'job_grade_id' => $grade,
                            'next_job_title_id' => null,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                }

                foreach (self::RANKS as $grade => $rank) {
                    $nextId = $titleIds[$grade - 1] ?? null;

                    DB::table('job_title')->where('id', $titleIds[$grade])->update(['next_job_title_id' => $nextId]);

                    $exists = DB::table('job_title_rules')
                        ->where('job_title_id', $titleIds[$grade])
                        ->where('job_grade_id', $grade)
                        ->exists();

                    if (!$exists) {
                        DB::table('job_title_rules')->insert([
                            'job_category_id' => $categoryId,
                            'job_title_id' => $titleIds[$grade],
                            'job_grade_id' => $grade,
                            'next_job_title_id' => $nextId,
                            'job_category' => $track,
                            'notes' => 'مسار المعلمين - TeacherJobTitlesSeeder',
                            'is_active' => true,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }
            }
        });
    }
}
