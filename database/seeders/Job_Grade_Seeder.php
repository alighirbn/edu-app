<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class Job_Grade_Seeder extends Seeder
{
  public function run(): void
  {
    // السماح بإدخال id = 0
    DB::statement("SET SESSION sql_mode = 'NO_AUTO_VALUE_ON_ZERO'");

    DB::table('job_grade')->insert([
      ['id' => 0,  'job_grade' => 'الدرجات الخاصة (العليا)', 'created_at' => now(), 'updated_at' => now()],
      ['id' => 1,  'job_grade' => 'الأولى',  'created_at' => now(), 'updated_at' => now()],
      ['id' => 2,  'job_grade' => 'الثانية', 'created_at' => now(), 'updated_at' => now()],
      ['id' => 3,  'job_grade' => 'الثالثة', 'created_at' => now(), 'updated_at' => now()],
      ['id' => 4,  'job_grade' => 'الرابعة', 'created_at' => now(), 'updated_at' => now()],
      ['id' => 5,  'job_grade' => 'الخامسة', 'created_at' => now(), 'updated_at' => now()],
      ['id' => 6,  'job_grade' => 'السادسة', 'created_at' => now(), 'updated_at' => now()],
      ['id' => 7,  'job_grade' => 'السابعة', 'created_at' => now(), 'updated_at' => now()],
      ['id' => 8,  'job_grade' => 'الثامنة', 'created_at' => now(), 'updated_at' => now()],
      ['id' => 9,  'job_grade' => 'التاسعة', 'created_at' => now(), 'updated_at' => now()],
      ['id' => 10, 'job_grade' => 'العاشرة', 'created_at' => now(), 'updated_at' => now()],
    ]);
  }
}
