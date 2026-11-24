<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * إجازة المعين المتفرغ (سنتين): ما تأثر على العلاوة والترفيع،
 * بس كتب الشكر الصادرة خلالها ما تمنح قدم (تبقى تلغي العقوبات).
 * الخاصية appreciation_credit انضافت بـ 2026_11_19، بس النوع نفسه ما چان مزروع.
 */
return new class extends Migration
{
    public function up(): void
    {
        $exists = DB::table('leave_types')->where('name', 'like', '%معين%متفرغ%')->exists();

        if ($exists) {
            DB::table('leave_types')->where('name', 'like', '%معين%متفرغ%')
                ->update(['appreciation_credit' => false, 'affects_service' => 'none']);

            return;
        }

        DB::table('leave_types')->insert([
            'name' => 'إجازة المعين المتفرغ',
            'name_en' => 'Full-Time Caregiver Leave',
            'affects_service' => 'none',
            'appreciation_credit' => false,
            'duration_months' => 24,
            'is_active' => true,
            'description' => 'إجازة المعين المتفرغ (سنتين) - لا تؤثر على العلاوة والترفيع، وكتب الشكر خلالها لا تمنح قدم',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('leave_types')->where('name', 'إجازة المعين المتفرغ')->delete();
    }
};
