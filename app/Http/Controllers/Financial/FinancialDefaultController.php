<?php

namespace App\Http\Controllers\Financial;

use App\Http\Controllers\Controller;
use App\Models\Basic\Employee\Academic_Achievement;
use App\Models\Basic\Employee\Agricultural_Risk;
use App\Models\Basic\Employee\Assignment_Type;
use App\Models\Basic\Employee\Children_Count;
use App\Models\Basic\Employee\Contract_Type;
use App\Models\Basic\Employee\Danager_Provision;
use App\Models\Basic\Employee\Driver_Allowance;
use App\Models\Basic\Employee\Electric_Shock;
use App\Models\Basic\Employee\Marital_Status;
use App\Models\Basic\Employee\Night_Watchman;
use App\Models\Basic\Employee\Scientific_Title_Stage;
use App\Models\Basic\Employee\Security_Guard;
use App\Models\Basic\Employee\University_Service;
use App\Models\Basic\Facility\Main_Section;

/** عرض قيم المخصصات والاستقطاعات المعتمدة بالحساب (التعديل من محرّر الجداول). */
class FinancialDefaultController extends Controller
{
    public function index()
    {
        // [المفتاح بجدول tables.view, العنوان, الموديل, عمود الاسم, [[عمود القيمة, عمود النوع, عنوان العمود], ...]]
        $definitions = [
            ['contract_type', 'نوع التوظيف (مقطوعة + تقاعد + رعاية + صندوق دعم)', Contract_Type::class, 'contract_type', [
                ['amount', 'amount_type_id', __('word.Fixed_allowances_amount')],
                ['amount_retirement', 'amount_type_id_retirement', __('word.retirement_amount')],
                ['amount_Social_Welfare_Fund', 'amount_type_id_Social_Welfare_Fund', __('word.Social_Welfare_Fund_amount')],
                ['amount_support_fund', 'amount_type_id_support_fund', __('word.support_fund_amount')],
            ]],
            ['main_sections', 'القاطع (مخصصات النقل)', Main_Section::class, 'main_sections', [['amount', 'amount_type_id', __('word.transportation_allowances_amount')]]],
            ['academic_achievements', 'الشهادة', Academic_Achievement::class, 'academic_achievement', [['amount', 'amount_type_id', __('word.Certificate_allowance_amount')]]],
            ['assignment_type', 'المنصب', Assignment_Type::class, 'assignment_type', [['amount', 'amount_type_id', __('word.Position_allowance_amount')]]],
            ['danager_provision', 'الخطورة', Danager_Provision::class, 'danager_provision', [['amount', 'amount_type_id', __('word.danager_allowance_amount')]]],
            ['scientific_title_stage', 'اللقب العلمي', Scientific_Title_Stage::class, 'scientific_title_stage', [['amount', 'amount_type_id', __('word.Scientific_title_allowance_amount')]]],
            ['university_service', 'الخدمة الجامعية', University_Service::class, 'university_service', [['amount', 'amount_type_id', __('word.University_service_allowance_amount')]]],
            ['marital_status', 'الحالة الزوجية', Marital_Status::class, 'marital_status', [['amount', 'amount_type_id', __('word.Marital_Status_allowance_amount')]]],
            ['children_count', 'عدد الأطفال', Children_Count::class, 'children_count', [['amount', 'amount_type_id', __('word.number_of_children_allowance_amount')]]],
            ['electric_shock', 'الصعقة الكهربائية', Electric_Shock::class, 'electric_shock', [['amount', 'amount_type_id', __('word.electric_shock_allowance_amount')]]],
            ['night_watchman', 'الحراسة الليلية', Night_Watchman::class, 'night_watchman', [['amount', 'amount_type_id', __('word.Night_watchman_allowance_amount')]]],
            ['security_guard', 'الحماية الأمنية', Security_Guard::class, 'security_guard', [['amount', 'amount_type_id', __('word.Security_guard_allowance_amount')]]],
            ['driver_allowance', 'السائق', Driver_Allowance::class, 'driver_allowance', [['amount', 'amount_type_id', __('word.driver_allowance_amount')]]],
            ['agricultural_risk', 'الخطورة الزراعية', Agricultural_Risk::class, 'agricultural_risk', [['amount', 'amount_type_id', __('word.agricultural_risk_allowance_amount')]]],
        ];

        $tables = collect($definitions)->map(fn ($d) => [
            'table' => $d[0],
            'title' => $d[1],
            'label' => $d[3],
            'columns' => $d[4],
            'rows' => $d[2]::orderBy('id')->get(),
        ]);

        return view('financial.financial_default.index', compact('tables'));
    }
}
