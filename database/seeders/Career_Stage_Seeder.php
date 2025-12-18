<?php

namespace Database\Seeders;

use App\Models\Basic\Employee\Career_Stage;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class Career_Stage_Seeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $career_stages = [
            '1',
            '2',
            '3',
            '4',
            '5',
            '6',
            '7',
            '8',
            '9',
            '10',
            '11',
        ];

        foreach ($career_stages as $career_stage) {
            Career_Stage::create(['career_stage' => $career_stage]);
        }

        // ✅ إضافة المراحل الإضافية (للموظفين في آخر درجة)
        // يمكن تعديل الحد الأقصى حسب الحاجة
        $maxAdditionalStages = config('hr.allowances.absolute_max_career_stage', 30);

        // إذا كان الحد غير محدود (null)، نضيف حتى 30 مرحلة
        if ($maxAdditionalStages === null) {
            $maxAdditionalStages = 30;
        }

        for ($i = 12; $i <= $maxAdditionalStages; $i++) {
            Career_Stage::create([
                'career_stage' => "{$i} (إضافية)"
            ]);
        }
    }
}
