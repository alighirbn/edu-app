<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * سلّم موظف الخدمة (فئة "معاون خدمة") حسب المستخدم 2026-11-26، حرفياً:
 *   10 موظف خدمة → 9 موظف خدمات اقدم → 8 موظف خدمة اقدم → 7 موظف خدمات → 6 موظف خدمات → 5 موظف خدمات (آخر السلّم)
 * قبل: 8 موظف خدمات → 7 معاون خدمة اقدم → 6 معاون خدمة اقدم → 5 رئيس معاون خدمة اقدم.
 *
 * العناوين 8–5 تنعاد تسميتها بنفس الـ IDs (الموظفين والقواعد ما يتغيرون)، والدرجتين 10 و9 تنضاف قبلها.
 */
return new class extends Migration
{
    private const NEW_NAMES = [8 => 'موظف خدمة اقدم', 7 => 'موظف خدمات', 6 => 'موظف خدمات', 5 => 'موظف خدمات'];
    private const OLD_NAMES = [8 => 'موظف خدمات', 7 => 'معاون خدمة اقدم', 6 => 'معاون خدمة اقدم', 5 => 'رئيس معاون خدمة اقدم'];
    private const ADDED = [10 => 'موظف خدمة', 9 => 'موظف خدمات اقدم'];

    public function up(): void
    {
        $categoryId = $this->categoryId();
        if (!$categoryId) {
            return; // قاعدة فارغة: JobCategoriesSeeder يزرع السلّم الجديد
        }

        $titles = $this->ladder($categoryId);
        if (!isset($titles[8])) {
            return;
        }

        DB::transaction(function () use ($categoryId, $titles) {
            foreach (self::NEW_NAMES as $grade => $name) {
                if (isset($titles[$grade])) {
                    DB::table('job_title')->where('id', $titles[$grade]->id)->update(['job_title' => $name, 'updated_at' => now()]);
                }
            }

            // 9 → 8، ثم 10 → 9
            $nextId = $titles[8]->id;
            foreach ([9, 10] as $grade) {
                if (isset($titles[$grade])) {
                    $nextId = $titles[$grade]->id;
                    continue;
                }

                $id = DB::table('job_title')->insertGetId([
                    'job_title' => self::ADDED[$grade],
                    'job_category_id' => $categoryId,
                    'job_grade_id' => $grade,
                    'next_job_title_id' => $nextId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $template = DB::table('job_title_rules')->where('job_title_id', $titles[8]->id)->first();
                DB::table('job_title_rules')->insert([
                    'job_category_id' => $categoryId,
                    'job_title_id' => $id,
                    'job_grade_id' => $grade,
                    'next_job_title_id' => $nextId,
                    'job_category' => $template->job_category ?? null,
                    'notes' => 'سلّم موظف الخدمة 2026-11-26',
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $nextId = $id;
            }
        });
    }

    public function down(): void
    {
        $categoryId = $this->categoryId();
        if (!$categoryId) {
            return;
        }

        $titles = $this->ladder($categoryId);

        DB::transaction(function () use ($titles) {
            foreach (self::ADDED as $grade => $name) {
                if (isset($titles[$grade]) && $titles[$grade]->job_title === $name) {
                    DB::table('job_title_rules')->where('job_title_id', $titles[$grade]->id)->delete();
                    DB::table('job_title')->where('id', $titles[$grade]->id)->delete();
                }
            }

            foreach (self::OLD_NAMES as $grade => $name) {
                if (isset($titles[$grade])) {
                    DB::table('job_title')->where('id', $titles[$grade]->id)->update(['job_title' => $name, 'updated_at' => now()]);
                }
            }
        });
    }

    private function categoryId(): ?int
    {
        // الـ seeder يسمّيها "معاون خدمة"، وعلى edu انعادت تسميتها "موظف خدمة"
        return DB::table('job_categories')->whereIn('category_name', ['معاون خدمة', 'موظف خدمة'])->orderBy('id')->value('id');
    }

    /** عناوين الفئة حسب الدرجة (عنوان واحد لكل درجة بهذا السلّم) */
    private function ladder(int $categoryId): array
    {
        return DB::table('job_title')
            ->where('job_category_id', $categoryId)
            ->get(['id', 'job_title', 'job_grade_id'])
            ->keyBy(fn ($t) => (int) $t->job_grade_id)
            ->all();
    }
};
