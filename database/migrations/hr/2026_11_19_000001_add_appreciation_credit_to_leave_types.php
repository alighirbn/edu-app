<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * هل كتب الشكر اللي تصدر خلال الإجازة (من الانفكاك للمباشرة) تمنح قدم؟
 * إجازة المعين المتفرغ: العلاوة والترفيع مستمرة، بس كتب الشكر خلالها ما تقدّم.
 * الكتاب يبقى يلغي العقوبات.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leave_types', function (Blueprint $table) {
            $table->boolean('appreciation_credit')->default(true)->after('affects_service')
                ->comment('كتب الشكر خلال الإجازة تمنح قدم؟');
        });

        DB::table('leave_types')
            ->where('name', 'like', '%معين متفرغ%')
            ->update(['appreciation_credit' => false]);
    }

    public function down(): void
    {
        Schema::table('leave_types', function (Blueprint $table) {
            $table->dropColumn('appreciation_credit');
        });
    }
};
