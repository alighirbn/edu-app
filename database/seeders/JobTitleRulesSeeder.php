<?php

namespace Database\Seeders;

use App\Models\HR\JobTitleRule;
use App\Models\Basic\Employee\Job_Title;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class JobTitleRulesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * 
     * هذا Seeder يحتوي على مسارات الترفيع للعناوين الوظيفية
     * 
     * المسارات المتضمنة:
     * 1. الموظفون القانونيون (الدرجة 7 → 3)
     * 2. المدرسون (الدرجة 7 → 3)
     */
    public function run(): void
    {
        // تنظيف الجدول أولاً
        DB::table('job_title_rules')->truncate();

        // ✅ 1. مسار الترفيع للموظفين القانونيين
        $this->seedLegalStaff();

        // ✅ 2. مسار الترفيع للمدرسين
        $this->seedTeachers();

        $this->command->info('✅ تم إنشاء قواعد العناوين الوظيفية بنجاح');
        $this->command->line('   - الموظفون القانونيون: درجة 7 → 3');
        $this->command->line('   - المدرسون: درجة 7 → 3');
    }

    /**
     * ✅ مسار الترفيع للموظفين القانونيين
     * 
     * الدرجة 7: معاون قانوني
     * الدرجة 6: قانوني
     * الدرجة 5: مشاور قانوني مساعد
     * الدرجة 4: مشاور قانوني
     * الدرجة 3: مشاور قانوني أقدم
     */
    protected function seedLegalStaff(): void
    {
        // البحث عن العناوين أو إنشاؤها إذا لم تكن موجودة
        $titles = [
            7 => $this->getOrCreateJobTitle('معاون قانوني'),
            6 => $this->getOrCreateJobTitle('قانوني'),
            5 => $this->getOrCreateJobTitle('مشاور قانوني مساعد'),
            4 => $this->getOrCreateJobTitle('مشاور قانوني'),
            3 => $this->getOrCreateJobTitle('مشاور قانوني أقدم'),
        ];

        // إنشاء القواعد
        $rules = [
            [
                'job_title_id' => $titles[7],
                'job_grade_id' => 7,
                'next_job_title_id' => $titles[6],
                'job_category' => 'قانوني',
                'notes' => 'من معاون قانوني إلى قانوني',
            ],
            [
                'job_title_id' => $titles[6],
                'job_grade_id' => 6,
                'next_job_title_id' => $titles[5],
                'job_category' => 'قانوني',
                'notes' => 'من قانوني إلى مشاور قانوني مساعد',
            ],
            [
                'job_title_id' => $titles[5],
                'job_grade_id' => 5,
                'next_job_title_id' => $titles[4],
                'job_category' => 'قانوني',
                'notes' => 'من مشاور قانوني مساعد إلى مشاور قانوني',
            ],
            [
                'job_title_id' => $titles[4],
                'job_grade_id' => 4,
                'next_job_title_id' => $titles[3],
                'job_category' => 'قانوني',
                'notes' => 'من مشاور قانوني إلى مشاور قانوني أقدم',
            ],
            [
                'job_title_id' => $titles[3],
                'job_grade_id' => 3,
                'next_job_title_id' => null,
                'job_category' => 'قانوني',
                'notes' => 'آخر درجة للمسار القانوني',
            ],
        ];

        foreach ($rules as $rule) {
            JobTitleRule::create($rule);
        }
    }

    /**
     * ✅ مسار الترفيع للمدرسين
     * 
     * الدرجة 7: مدرس رابع
     * الدرجة 6: مدرس ثالث
     * الدرجة 5: مدرس ثاني
     * الدرجة 4: مدرس أول
     * الدرجة 3: مدرس خبير
     */
    protected function seedTeachers(): void
    {
        // البحث عن العناوين أو إنشاؤها إذا لم تكن موجودة
        $titles = [
            7 => $this->getOrCreateJobTitle('مدرس رابع'),
            6 => $this->getOrCreateJobTitle('مدرس ثالث'),
            5 => $this->getOrCreateJobTitle('مدرس ثاني'),
            4 => $this->getOrCreateJobTitle('مدرس أول'),
            3 => $this->getOrCreateJobTitle('مدرس خبير'),
        ];

        // إنشاء القواعد
        $rules = [
            [
                'job_title_id' => $titles[7],
                'job_grade_id' => 7,
                'next_job_title_id' => $titles[6],
                'job_category' => 'تدريسي',
                'notes' => 'من مدرس رابع إلى مدرس ثالث',
            ],
            [
                'job_title_id' => $titles[6],
                'job_grade_id' => 6,
                'next_job_title_id' => $titles[5],
                'job_category' => 'تدريسي',
                'notes' => 'من مدرس ثالث إلى مدرس ثاني',
            ],
            [
                'job_title_id' => $titles[5],
                'job_grade_id' => 5,
                'next_job_title_id' => $titles[4],
                'job_category' => 'تدريسي',
                'notes' => 'من مدرس ثاني إلى مدرس أول',
            ],
            [
                'job_title_id' => $titles[4],
                'job_grade_id' => 4,
                'next_job_title_id' => $titles[3],
                'job_category' => 'تدريسي',
                'notes' => 'من مدرس أول إلى مدرس خبير',
            ],
            [
                'job_title_id' => $titles[3],
                'job_grade_id' => 3,
                'next_job_title_id' => null,
                'job_category' => 'تدريسي',
                'notes' => 'آخر درجة للمسار التدريسي',
            ],
        ];

        foreach ($rules as $rule) {
            JobTitleRule::create($rule);
        }
    }

    /**
     * الحصول على العنوان الوظيفي أو إنشاؤه إذا لم يكن موجوداً
     * 
     * @param string $titleName اسم العنوان الوظيفي
     * @return int معرف العنوان الوظيفي
     */
    protected function getOrCreateJobTitle(string $titleName): int
    {
        $jobTitle = Job_Title::firstOrCreate(
            ['job_title' => $titleName],
            ['job_title' => $titleName]
        );

        return $jobTitle->id;
    }
}
