<?php

namespace Database\Seeders;

use App\Models\HR\PenaltyType;
use Illuminate\Database\Seeder;

class PenaltyTypeSeeder extends Seeder
{
    public function run(): void
    {
        $penaltyTypes = [
            [
                'penalty_name' => 'إنذار كتابي',
                'delay_months' => 3,
                'affects_allowance' => true,
                'affects_promotion' => true,
                'description' => 'إنذار كتابي يؤدي إلى تأخير 3 أشهر',
            ],
            [
                'penalty_name' => 'لفت نظر',
                'delay_months' => 1,
                'affects_allowance' => true,
                'affects_promotion' => false,
                'description' => 'لفت نظر يؤدي إلى تأخير شهر واحد في العلاوة',
            ],
            [
                'penalty_name' => 'قطع راتب أسبوع',
                'delay_months' => 2,
                'affects_allowance' => true,
                'affects_promotion' => true,
                'description' => 'قطع راتب أسبوع مع تأخير شهرين',
            ],
            [
                'penalty_name' => 'قطع راتب شهر',
                'delay_months' => 6,
                'affects_allowance' => true,
                'affects_promotion' => true,
                'description' => 'قطع راتب شهر مع تأخير 6 أشهر',
            ],
            [
                'penalty_name' => 'إيقاف عن العمل',
                'delay_months' => 12,
                'affects_allowance' => true,
                'affects_promotion' => true,
                'description' => 'إيقاف عن العمل لفترة مع تأخير سنة كاملة',
            ],
            [
                'penalty_name' => 'عقوبة إدارية',
                'delay_months' => 4,
                'affects_allowance' => true,
                'affects_promotion' => true,
                'description' => 'عقوبة إدارية عامة',
            ],
        ];

        foreach ($penaltyTypes as $penaltyType) {
            PenaltyType::create($penaltyType);
        }
    }
}
