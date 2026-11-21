<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * مسارا "معلم" (دبلوم) و"معلم جامعي" (بكالوريوس) للمدارس الابتدائية.
 *
 * الدرجات: خامس=8، رابع=7، ثالث=6، ثاني=5، أول=4، أقدم=3، أقدم ثاني=2، أقدم أول=1
 * - رابع..أقدم مؤكدة من بيانات الموظفين الحقيقية؛ خامس=8 مستنتجة من التسلسل.
 * - أقدم ثاني=2 وأقدم أول=1 (2026-11-18): جدول تعديل قانون الملاك 2024 (moj.gov.iq) فيه
 *   "الاولى مدرس اقدم اول"، ودليل رواتب الكوادر التربوية يذكر المسارين بنفس الترتيب.
 * - المعلم (دبلوم) ينتهي بالدرجة 2 (أقدم ثاني)، والمعلم الجامعي يوصل للدرجة 1 (أقدم أول).
 *
 * آمن للتكرار: ما ينشئ شي موجود، ويحدّث ربط "العنوان التالي" للسلّم كله.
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
        2 => 'أقدم ثاني',
        1 => 'أقدم أول',
    ];

    private const TRACKS = [
        'معلم' => 'Primary Teacher (Diploma)',
        'معلم جامعي' => 'Primary Teacher (Bachelor)',
    ];

    /** أعلى درجة (أصغر رقم) لكل مسار */
    private const TOP_GRADE = [
        'معلم' => 2,
        'معلم جامعي' => 1,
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
                        'is_teaching' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                // عنوان تدريسي: ما يخضع لقاعدة مطابقة الشهادة وسنوات الخدمة
                DB::table('job_categories')->where('id', $categoryId)->update(['is_teaching' => true]);

                // العناوين من الأدنى للأعلى، وكل واحد يشير للي بعده
                $ranks = array_filter(self::RANKS, fn ($grade) => $grade >= self::TOP_GRADE[$track], ARRAY_FILTER_USE_KEY);
                $titleIds = [];
                foreach ($ranks as $grade => $rank) {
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

                foreach ($ranks as $grade => $rank) {
                    $nextId = $titleIds[$grade - 1] ?? null;

                    DB::table('job_title')->where('id', $titleIds[$grade])->update(['next_job_title_id' => $nextId]);

                    $rule = DB::table('job_title_rules')
                        ->where('job_title_id', $titleIds[$grade])
                        ->where('job_grade_id', $grade);

                    if ($rule->exists()) {
                        // ✅ "أقدم" كان آخر السلّم (next = null)، فلازم يتحدّث لما ينضاف اللي بعده
                        $rule->update(['next_job_title_id' => $nextId, 'updated_at' => now()]);
                    } else {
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
