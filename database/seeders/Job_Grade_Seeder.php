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
      ['id' => 0,  'job_grade' => 'الخاصة', 'created_at' => now(), 'updated_at' => now()],
      ['id' => 1,  'job_grade' => '1',  'created_at' => now(), 'updated_at' => now()],
      ['id' => 2,  'job_grade' => '2', 'created_at' => now(), 'updated_at' => now()],
      ['id' => 3,  'job_grade' => '3', 'created_at' => now(), 'updated_at' => now()],
      ['id' => 4,  'job_grade' => '4', 'created_at' => now(), 'updated_at' => now()],
      ['id' => 5,  'job_grade' => '5', 'created_at' => now(), 'updated_at' => now()],
      ['id' => 6,  'job_grade' => '6', 'created_at' => now(), 'updated_at' => now()],
      ['id' => 7,  'job_grade' => '7', 'created_at' => now(), 'updated_at' => now()],
      ['id' => 8,  'job_grade' => '8', 'created_at' => now(), 'updated_at' => now()],
      ['id' => 9,  'job_grade' => '9', 'created_at' => now(), 'updated_at' => now()],
      ['id' => 10, 'job_grade' => '10', 'created_at' => now(), 'updated_at' => now()],
    ]);
  }
}
