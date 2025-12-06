<?php

namespace Database\Seeders;

use App\Models\Basic\Employee\Job_Title;
use App\Models\HR\JobCategory;
use Illuminate\Database\Seeder;

class Job_Title_Seeder extends Seeder
{
  public function run(): void
  {
    // ✅ جلب أو إنشاء فئة قانونية
    $category = JobCategory::firstOrCreate([
      'category_name' => 'المسار القانوني',
    ], [
      'is_active' => true,
      'sort_order' => 1,
    ]);

    // ✅ تعريف المسميات من الأعلى إلى الأدنى
    $titles = [
      ['name' => 'مستشار', 'grade' => 1],
      ['name' => 'مساعد مستشار', 'grade' => 2],
      ['name' => 'مشاور قانوني اقدم', 'grade' => 3],
      ['name' => 'مشاور قانوني', 'grade' => 4],
      ['name' => 'مشاور قانوني مساعد', 'grade' => 5],
      ['name' => 'قانوني', 'grade' => 6],
      ['name' => 'معاون قانوني', 'grade' => 7],
    ];

    $created = [];

    // ✅ 1. إنشاء المسميات بدون ربط
    foreach ($titles as $item) {
      $jobTitle = Job_Title::create([
        'job_title' => $item['name'],
        'job_category_id' => $category->id,
        'job_grade_id' => $item['grade'],
        'next_job_title_id' => null,
      ]);

      $created[] = $jobTitle;
    }

    // ✅ 2. ربط مسار الترقية
    for ($i = 0; $i < count($created) - 1; $i++) {
      $created[$i]->update([
        'next_job_title_id' => $created[$i + 1]->id
      ]);
    }

    // ✅ إضافة مسمى افتراضي "غير محدد" (اختياري)
    Job_Title::firstOrCreate([
      'job_title' => 'غير محدد',
    ], [
      'job_category_id' => $category->id,
      'job_grade_id' => 99,
      'next_job_title_id' => null,
    ]);
  }
}
