<?php

namespace Database\Seeders;

use App\Models\Basic\Employee\Bank_Name;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class BankNameSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $banks = [
            [
                'name' => 'بنك الرافدين',
                'code' => 'RAFIDAIN',
                'description' => 'مصرف حكومي عراقي',
                'is_active' => true,
            ],
            [
                'name' => 'بنك الرشيد',
                'code' => 'RASHEED',
                'description' => 'مصرف حكومي عراقي',
                'is_active' => true,
            ],
            [
                'name' => 'المصرف التجاري العراقي',
                'code' => 'TBI',
                'description' => 'المصرف التجاري العراقي',
                'is_active' => true,
            ],
            [
                'name' => 'مصرف الشرق الأوسط العراقي للاستثمار',
                'code' => 'MEIB',
                'description' => 'مصرف أهلي خاص',
                'is_active' => true,
            ],
            [
                'name' => 'بنك بغداد',
                'code' => 'BAGHDAD',
                'description' => 'مصرف أهلي خاص',
                'is_active' => true,
            ],
            [
                'name' => 'مصرف الاستثمار العراقي',
                'code' => 'IIB',
                'description' => 'مصرف أهلي خاص',
                'is_active' => true,
            ],
            [
                'name' => 'مصرف الموصل للتنمية والاستثمار',
                'code' => 'MOSUL',
                'description' => 'مصرف أهلي خاص',
                'is_active' => true,
            ],
            [
                'name' => 'مصرف الاتحاد العراقي',
                'code' => 'UIB',
                'description' => 'مصرف أهلي خاص',
                'is_active' => true,
            ],
            [
                'name' => 'مصرف الخليج التجاري',
                'code' => 'GULF',
                'description' => 'مصرف أهلي خاص',
                'is_active' => true,
            ],
            [
                'name' => 'مصرف الائتمان العراقي',
                'code' => 'CREDIT',
                'description' => 'مصرف أهلي خاص',
                'is_active' => true,
            ],
            [
                'name' => 'مصرف الأهلي العراقي',
                'code' => 'AIB',
                'description' => 'مصرف أهلي خاص',
                'is_active' => true,
            ],
            [
                'name' => 'مصرف البصرة الدولي',
                'code' => 'BASRAH',
                'description' => 'مصرف أهلي خاص',
                'is_active' => true,
            ],
            [
                'name' => 'مصرف سومر التجاري',
                'code' => 'SUMER',
                'description' => 'مصرف أهلي خاص',
                'is_active' => true,
            ],
            [
                'name' => 'المصرف المتحد للاستثمار',
                'code' => 'UIB',
                'description' => 'مصرف أهلي خاص',
                'is_active' => true,
            ],
            [
                'name' => 'المصرف العراقي الإسلامي للاستثمار والتنمية',
                'code' => 'IIIB',
                'description' => 'مصرف إسلامي',
                'is_active' => true,
            ],
            [
                'name' => 'مصرف كوردستان الدولي',
                'code' => 'KIB',
                'description' => 'مصرف أهلي خاص',
                'is_active' => true,
            ],
            [
                'name' => 'بنك الأقليم التجاري',
                'code' => 'REGION',
                'description' => 'مصرف أهلي خاص',
                'is_active' => true,
            ],
            [
                'name' => 'مصرف أشور الدولي',
                'code' => 'ASHUR',
                'description' => 'مصرف أهلي خاص',
                'is_active' => true,
            ],
            [
                'name' => 'مصرف بابل',
                'code' => 'BABEL',
                'description' => 'مصرف أهلي خاص',
                'is_active' => true,
            ],
            [
                'name' => 'مصرف الإيلاف الإسلامي',
                'code' => 'ELAF',
                'description' => 'مصرف إسلامي',
                'is_active' => true,
            ],
        ];

        foreach ($banks as $bank) {
            Bank_Name::create($bank);
        }
    }
}
