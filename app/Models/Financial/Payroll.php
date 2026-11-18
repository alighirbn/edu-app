<?php

namespace App\Models\Financial;

use App\Models\Basic\Employee\Employee;
use App\Models\Basic\Facility\Facility;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payroll extends Model
{
    use HasFactory;
    protected $table = 'payroll';

    /**
     * مخصصات تنحسب من جداول البحث المرتبطة بالموظف.
     * id = عمود الـ ID بالموظف (ويتخزن بـ payroll_last_values)، relation = مسار العلاقة من الموظف،
     * amount/type = أعمدة القيمة ونوعها (1 مبلغ، 2 نسبة من الاسمي).
     */
    public const DYNAMIC_ALLOWANCES = [
        'Fixed_allowances_amount' => ['id' => 'contract_type_id', 'relation' => 'get_contract_type', 'amount' => 'amount', 'type' => 'amount_type_id'],
        'transportation_allowances_amount' => ['id' => 'main_section_id', 'relation' => 'payroll_facility.get_main_section_id', 'amount' => 'amount', 'type' => 'amount_type_id'],
        'Certificate_allowance_amount' => ['id' => 'academic_achievement_id', 'relation' => 'get_academic_achievement', 'amount' => 'amount', 'type' => 'amount_type_id'],
        'Position_allowance_amount' => ['id' => 'assignment_type_id', 'relation' => 'get_assignment_type', 'amount' => 'amount', 'type' => 'amount_type_id'],
        'danager_allowance_amount' => ['id' => 'danager_provision_id', 'relation' => 'get_danager_provision', 'amount' => 'amount', 'type' => 'amount_type_id'],
        'electric_shock_allowance_amount' => ['id' => 'electric_shock_id', 'relation' => 'get_electric_shock', 'amount' => 'amount', 'type' => 'amount_type_id'],
        'University_service_allowance_amount' => ['id' => 'university_service_id', 'relation' => 'get_university_service', 'amount' => 'amount', 'type' => 'amount_type_id'],
        'Scientific_title_allowance_amount' => ['id' => 'scientific_title_stage_id', 'relation' => 'get_scientific_title_stage', 'amount' => 'amount', 'type' => 'amount_type_id'],
        'Marital_Status_allowance_amount' => ['id' => 'marital_status_id', 'relation' => 'get_marital_status', 'amount' => 'amount', 'type' => 'amount_type_id'],
        'number_of_children_allowance_amount' => ['id' => 'children_count_id', 'relation' => 'get_children_count', 'amount' => 'amount', 'type' => 'amount_type_id'],
        'Night_watchman_allowance_amount' => ['id' => 'night_watchman_id', 'relation' => 'get_night_watchman', 'amount' => 'amount', 'type' => 'amount_type_id'],
        'Security_guard_allowance_amount' => ['id' => 'security_guard_id', 'relation' => 'get_security_guard', 'amount' => 'amount', 'type' => 'amount_type_id'],
        'driver_allowance_amount' => ['id' => 'driver_allowance_id', 'relation' => 'get_driver_allowance', 'amount' => 'amount', 'type' => 'amount_type_id'],
        'agricultural_risk_allowance_amount' => ['id' => 'agricultural_risk_id', 'relation' => 'get_agricultural_risk', 'amount' => 'amount', 'type' => 'amount_type_id'],
    ];

    /** مخصصات تنكتب يدوياً. */
    public const MANUAL_ALLOWANCES = [
        'currency_difference_allowance_amount',
        'Debit_increases_1_allowance_amount',
        'Debit_increases_2_allowance_amount',
        'Previous_salary_allowance_amount',
        'Tuition_expenses_allowance_amount',
        'Trustees_amount',
    ];

    /** استقطاعات تنحسب من نوع التوظيف (contract_type). */
    public const DYNAMIC_DEDUCTIONS = [
        'retirement_amount' => ['id' => 'contract_type_id', 'relation' => 'get_contract_type', 'amount' => 'amount_retirement', 'type' => 'amount_type_id_retirement'],
        'Social_Welfare_Fund_amount' => ['id' => 'contract_type_id', 'relation' => 'get_contract_type', 'amount' => 'amount_Social_Welfare_Fund', 'type' => 'amount_type_id_Social_Welfare_Fund'],
        'support_fund_amount' => ['id' => 'contract_type_id', 'relation' => 'get_contract_type', 'amount' => 'amount_support_fund', 'type' => 'amount_type_id_support_fund'],
    ];

    /** استقطاعات تنكتب يدوياً. */
    public const MANUAL_DEDUCTIONS = [
        'retirement_contributions_amount',
        'tax_deduction_amount',
        'Medical_Insurance_amount',
        'life_insurance_amount',
        'stamp_fee_amount',
        'central_Statistical_Organization_amount',
    ];

    /** عدد خانات كتب التنفيذ (implementation_mail_{n}_id / _amount). */
    public const MAIL_COUNT = 21;

    /** نوع المبلغ: نسبة من الراتب الاسمي. */
    public const AMOUNT_TYPE_PERCENT = 2;

    /** الـ ID اللي يتخزن بآخر القيم لما المحاسب يتجاوز المبلغ يدوياً ("غير محدد"). */
    public const UNSPECIFIED_ID = 1;

    protected $casts = [
        'overridden_fields' => 'array',
    ];

    public static function allowanceFields(): array
    {
        return array_merge(array_keys(self::DYNAMIC_ALLOWANCES), self::MANUAL_ALLOWANCES);
    }

    public static function deductionFields(): array
    {
        return array_merge(self::MANUAL_DEDUCTIONS, array_keys(self::DYNAMIC_DEDUCTIONS));
    }

    public static function mailAmountFields(): array
    {
        return array_map(fn ($i) => "implementation_mail_{$i}_amount", range(1, self::MAIL_COUNT));
    }

    public static function mailIdFields(): array
    {
        return array_map(fn ($i) => "implementation_mail_{$i}_id", range(1, self::MAIL_COUNT));
    }

    /** الراتب الاسمي + المخصصات. */
    public function getGrossAmountAttribute(): int
    {
        return (int) $this->nominal_salary_amount
            + array_sum(array_map(fn ($f) => (int) $this->{$f}, self::allowanceFields()));
    }

    /** الاستقطاعات + كتب التنفيذ. */
    public function getDeductionsTotalAttribute(): int
    {
        return array_sum(array_map(fn ($f) => (int) $this->{$f}, array_merge(self::deductionFields(), self::mailAmountFields())));
    }

    public function get_employee()
    {
        return $this->hasone(Employee::class, 'id', 'employee_id');
    }
    public function get_facility()
    {
        return $this->hasone(Facility::class, 'id', 'facility_id');
    }
    public function get_financial_month()
    {
        return $this->hasone(Payroll_Date::class, 'id', 'financial_month_id');
    }
    public function get_financial_accountent()
    {
        return $this->hasone(Financial_Accountant::class, 'id', 'financial_accountent_id');
    }
    public function get_user_create()
    {
        return $this->hasone(User::class, 'id', 'user_id_create');
    }
    public function get_user_update()
    {
        return $this->hasone(User::class, 'id', 'user_id_update');
    }
    protected $fillable = [

        'employee_id',
        'financial_month_id',
        'financial_accountent_id',
        'facility_id',
        'user_id_create',
        'user_id_update',
        'url_address',
        'payroll_year',
        'payroll_month',
        'payroll_days',
        'payroll_missing_days',
        'nominal_salary_amount',
        'overridden_fields',

        // allowances
        'Fixed_allowances_amount',
        'transportation_allowances_amount',
        'Certificate_allowance_amount',
        'Position_allowance_amount',
        'danager_allowance_amount',
        'electric_shock_allowance_amount',
        'University_service_allowance_amount',
        'Scientific_title_allowance_amount',
        'Marital_Status_allowance_amount',
        'number_of_children_allowance_amount',
        'Night_watchman_allowance_amount',
        'Security_guard_allowance_amount',
        'currency_difference_allowance_amount',

        'Debit_increases_1_allowance_amount',
        'Debit_increases_1_allowance_note',

        'Debit_increases_2_allowance_amount',
        'Debit_increases_2_allowance_note',

        'Previous_salary_allowance_amount',
        'Tuition_expenses_allowance_amount',
        'Trustees_amount',
        'driver_allowance_amount',
        'agricultural_risk_allowance_amount',
        'total_salary_amount',

        //deduction
        'retirement_contributions_amount',
        'retirement_amount',
        'tax_deduction_amount',
        'Social_Welfare_Fund_amount',
        'Medical_Insurance_amount',
        'life_insurance_amount',
        'stamp_fee_amount',
        'support_fund_amount',
        'central_Statistical_Organization_amount',

        //mail
        'implementation_mail_1_id', 'implementation_mail_1_amount',
        'implementation_mail_2_id', 'implementation_mail_2_amount',
        'implementation_mail_3_id', 'implementation_mail_3_amount',
        'implementation_mail_4_id', 'implementation_mail_4_amount',
        'implementation_mail_5_id', 'implementation_mail_5_amount',
        'implementation_mail_6_id', 'implementation_mail_6_amount',
        'implementation_mail_7_id', 'implementation_mail_7_amount',
        'implementation_mail_8_id', 'implementation_mail_8_amount',
        'implementation_mail_9_id', 'implementation_mail_9_amount',
        'implementation_mail_10_id', 'implementation_mail_10_amount',
        'implementation_mail_11_id', 'implementation_mail_11_amount',
        'implementation_mail_12_id', 'implementation_mail_12_amount',
        'implementation_mail_13_id', 'implementation_mail_13_amount',
        'implementation_mail_14_id', 'implementation_mail_14_amount',
        'implementation_mail_15_id', 'implementation_mail_15_amount',
        'implementation_mail_16_id', 'implementation_mail_16_amount',
        'implementation_mail_17_id', 'implementation_mail_17_amount',
        'implementation_mail_18_id', 'implementation_mail_18_amount',
        'implementation_mail_19_id', 'implementation_mail_19_amount',
        'implementation_mail_20_id', 'implementation_mail_20_amount',
        'implementation_mail_21_id', 'implementation_mail_21_amount',
    ];
}
