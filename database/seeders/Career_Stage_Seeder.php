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
        // إضافة المراحل من 1 إلى 27
        // المراحل 1-11: المراحل الأساسية
        // المراحل 12-27: المراحل الإضافية التي تأخذ علاوات الدرجة الأصغر
        for ($i = 1; $i <= 27; $i++) {
            Career_Stage::create(['career_stage' => (string)$i]);
        }
    }
}
