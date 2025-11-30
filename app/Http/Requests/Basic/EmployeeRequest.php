<?php

namespace App\Http\Requests\Basic;

use App\Models\Basic\Employee\Employee;
use Illuminate\Foundation\Http\FormRequest;

class EmployeeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\Rule|array|string>
     */
    public function rules(): array
    {
        return [
            'id' => ['nullable', 'numeric'],
            'job_number' => ['required', \Illuminate\Validation\Rule::unique(Employee::class, 'job_number')->ignore($this->id), 'digits:9'],
            'url_address' => ['required', 'string', 'max:100'],
            'user_id_create' => ['nullable', 'numeric'],
            'user_id_update' => ['nullable', 'numeric'],

            // Foreign keys
            'facility_id' => ['nullable', 'numeric'],
            'salary_address_id' => ['nullable', 'numeric'],
            'spouse_job_id' => ['nullable', 'numeric'],
            'children_count_id' => ['required', 'numeric'],
            'marital_status_id' => ['required', 'numeric'],
            'nationality_id' => ['required', 'numeric'],
            'mother_language_id' => ['required', 'numeric'],
            'gender_id' => ['required', 'numeric'],
            'driver_allowance_id' => ['nullable', 'numeric'],
            'agricultural_risk_id' => ['nullable', 'numeric'],
            'electric_shock_id' => ['nullable', 'numeric'],
            'university_service_id' => ['nullable', 'numeric'],
            'danager_provision_id' => ['nullable', 'numeric'],
            'night_watchman_id' => ['nullable', 'numeric'],
            'security_guard_id' => ['nullable', 'numeric'],
            'employee_status_id' => ['required', 'numeric'],
            'contract_type_id' => ['required', 'numeric'],
            'employment_type_id' => ['required', 'numeric'],
            'assignment_type_id' => ['required', 'numeric'],
            'job_title_id' => ['required', 'numeric'],
            'job_grade_id' => ['required', 'numeric'],
            'career_stage_id' => ['required', 'numeric'],
            'teaching_specialization_id' => ['required', 'numeric'],
            'political_dismissal_type_id' => ['nullable', 'numeric'],
            'first_academic_achievement_id' => ['required', 'numeric'],
            'academic_achievement_id' => ['required', 'numeric'],
            'scientific_title_stage_id' => ['required', 'numeric'],

            // Personal info
            'name' => ['required', 'string', 'max:20'],
            'father_name' => ['required', 'string', 'max:20'],
            'grandfather_name' => ['required', 'string', 'max:20'],
            'fourth_grandfather_name' => ['nullable', 'string', 'max:20'],
            'surname' => ['nullable', 'string', 'max:20'],
            'full_name' => ['required', 'string', 'max:100'],
            'mother_name' => ['nullable', 'string', 'max:20'],
            'mother_father_name' => ['nullable', 'string', 'max:20'],
            'mother_grandfather_name' => ['nullable', 'string', 'max:20'],
            'mother_surname' => ['nullable', 'string', 'max:20'],
            'mother_full_name' => ['required', 'string', 'max:80'],
            'date_of_birth' => ['nullable', 'date'],
            'place_of_birth' => ['nullable', 'string', 'max:50'],
            'first_husband_name' => ['nullable', 'string', 'max:20'],
            'husband_father_name' => ['nullable', 'string', 'max:20'],
            'husband_grandfather_name' => ['nullable', 'string', 'max:20'],
            'husband_surname' => ['nullable', 'string', 'max:20'],
            'employee_phone_number' => ['nullable', 'string', 'max:16'],
            'employee_email' => ['nullable', 'email', 'max:50'],
            'is_spouse_disabled' => ['nullable', 'boolean'],

            // Financial info
            'card_id' => ['nullable', 'string', 'max:20'],
            'bank_name_id' => ['nullable', 'numeric'],
            'bank_account' => ['nullable', 'string', 'max:30'],
            'iban_code' => ['nullable', 'string', 'max:50'],

            // National card info
            'is_national_card' => ['nullable', 'numeric', 'max:1'],
            'national_card_number' => ['nullable', 'string', 'max:12'],
            'national_card_date_of_issue' => ['nullable', 'date'],
            'national_card_issuing_authority' => ['nullable', 'string', 'max:50'],
            'national_card_family_number' => ['nullable', 'string', 'max:20'],

            // Civil status info
            'civil_status_identity_number' => ['nullable', 'string', 'max:20'],
            'civil_status_registry_number' => ['nullable', 'string', 'max:20'],
            'civil_status_newspaper_number' => ['nullable', 'string', 'max:20'],
            'civil_status_issue_date' => ['nullable', 'date'],
            'civil_status_issuer' => ['nullable', 'string', 'max:50'],

            // Nationality certificate info
            'nationality_certificate_number' => ['nullable', 'string', 'max:20'],
            'nationality_certificate_authority_issuing' => ['nullable', 'string', 'max:50'],
            'nationality_certificate_authority_issuing_date' => ['nullable', 'date'],
            'nationality_certificate_authority_issuing_wallet' => ['nullable', 'string', 'max:20'],

            // Housing card info
            'housing_card_number' => ['nullable', 'string', 'max:20'],
            'housing_card_date_of_issue' => ['nullable', 'date'],
            'housing_card_issuing_authority' => ['nullable', 'string', 'max:50'],
            'housing_card_residence_address' => ['nullable', 'string', 'max:100'],
            'housing_card_governorate' => ['nullable', 'string', 'max:20'],
            'housing_card_district' => ['nullable', 'string', 'max:20'],
            'housing_card_neighborhood' => ['nullable', 'string', 'max:20'],
            'housing_card_house_number' => ['nullable', 'string', 'max:20'],
            'housing_card_nearest_point_of_reference' => ['nullable', 'string', 'max:50'],
            'housing_card_mukhtar_name' => ['nullable', 'string', 'max:20'],

            // First certificate info
            'certificate_of_appointment' => ['nullable', 'string', 'max:20'],
            'certificate_of_appointment_graduation_year' => ['nullable', 'string', 'max:9'],
            'certificate_of_appointment_university_institute_school_name' => ['nullable', 'string', 'max:50'],
            'certificate_of_appointment_college_name' => ['nullable', 'string', 'max:50'],
            'certificate_of_appointment_major' => ['nullable', 'string', 'max:50'],
            'certificate_of_appointment_mark' => ['nullable', 'string', 'max:5'],

            // Last certificate info
            'last_certificate_obtained' => ['nullable', 'string', 'max:20'],
            'last_year_of_graduation' => ['nullable', 'string', 'max:9'],
            'last_name_of_the_university' => ['nullable', 'string', 'max:50'],
            'last_university_institute_school_name' => ['nullable', 'string', 'max:50'],
            'last_name_of_the_college' => ['nullable', 'string', 'max:50'],
            'last_major' => ['nullable', 'string', 'max:50'],
            'last_certificate_of_appointment_mark' => ['nullable', 'string', 'max:5'],

            // Scientific title
            'is_scientific_title' => ['nullable', 'numeric', 'max:1'],
            'scientific_title_date' => ['nullable', 'date'],

            // Appointment info
            'appointment_date' => ['nullable', 'date'],
            'appointment_ministerial_order_number' => ['nullable', 'string', 'max:20'],
            'appointment_ministerial_order_date' => ['nullable', 'date'],
            'appointment_administrative_order_number' => ['nullable', 'string', 'max:20'],
            'appointment_administrative_order_date' => ['nullable', 'date'],
            'appointment_first_initiation_number' => ['nullable', 'string', 'max:20'],
            'appointment_first_initiation_date' => ['nullable', 'date'],
            'nominal_salary' => ['nullable', 'numeric', 'max:9999999'],
            'total_salary' => ['nullable', 'numeric', 'max:9999999'],
            'job_grade_date' => ['nullable', 'date'],
            'career_stage_date' => ['nullable', 'date'],

            // Allowance and promotion calculations
            'next_allowance_date' => ['nullable', 'date'],
            'next_promotion_date' => ['nullable', 'date'],
            'promotion_credit_months' => ['nullable', 'numeric', 'max:999'],
            'total_appreciation_months' => ['nullable', 'numeric', 'max:999'],
            'total_penalty_months' => ['nullable', 'numeric', 'max:999'],

            // Political dismissal
            'is_political_dismissal' => ['nullable', 'numeric', 'max:1'],
            'political_dismissal_duration_from' => ['nullable', 'date'],
            'political_dismissal_duration_to' => ['nullable', 'date'],
            'political_dismissal_years' => ['nullable', 'numeric', 'max:99'],
            'political_dismissal_months' => ['nullable', 'numeric', 'max:12'],
            'political_dismissal_days' => ['nullable', 'numeric', 'max:31'],
            'political_dismissal_order_number' => ['nullable', 'string', 'max:20'],
            'political_dismissal_order_date' => ['nullable', 'date'],
            'political_dismissal_reappointment_number' => ['nullable', 'string', 'max:20'],
            'political_dismissal_date_reappointment' => ['nullable', 'date'],
            'political_dismissal_ministerial_reappointment_number' => ['nullable', 'string', 'max:20'],
            'political_dismissal_ministerial_reappointment_date' => ['nullable', 'date'],
        ];
    }

    /**
     * Get custom validation messages
     */
    public function messages(): array
    {
        return [
            'job_number.required' => 'رقم الأمر الوزاري مطلوب',
            'job_number.unique' => 'رقم الأمر الوزاري موجود مسبقاً',
            'job_number.digits' => 'رقم الأمر الوزاري يجب أن يكون 9 أرقام',
            'name.required' => 'الاسم مطلوب',
            'father_name.required' => 'اسم الأب مطلوب',
            'grandfather_name.required' => 'اسم الجد مطلوب',
            'full_name.required' => 'الاسم الكامل مطلوب',
            'mother_full_name.required' => 'اسم الأم الكامل مطلوب',
            'employee_email.email' => 'البريد الإلكتروني غير صحيح',
            'marital_status_id.required' => 'الحالة الاجتماعية مطلوبة',
            'gender_id.required' => 'الجنس مطلوب',
            'nationality_id.required' => 'الجنسية مطلوبة',
            'employee_status_id.required' => 'حالة الموظف مطلوبة',
            'contract_type_id.required' => 'نوع العقد مطلوب',
            'employment_type_id.required' => 'نوع التوظيف مطلوب',
            'job_title_id.required' => 'العنوان الوظيفي مطلوب',
            'job_grade_id.required' => 'الدرجة الوظيفية مطلوبة',
            'career_stage_id.required' => 'المرحلة الوظيفية مطلوبة',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Generate URL address if not exists
        if (!$this->url_address) {
            $this->merge(['url_address' => $this->get_random_string(64)]);
        }

        // Build full name from components
        $full_name = trim(
            $this->get('name') . ' ' .
                $this->get('father_name') . ' ' .
                $this->get('grandfather_name') . ' ' .
                $this->get('fourth_grandfather_name') . ' ' .
                $this->get('surname'),
            ' '
        );
        $this->merge(['full_name' => $full_name]);

        // Build mother full name from components
        $mother_full_name = trim(
            $this->get('mother_name') . ' ' .
                $this->get('mother_father_name') . ' ' .
                $this->get('mother_grandfather_name') . ' ' .
                $this->get('mother_surname'),
            ' '
        );
        $this->merge(['mother_full_name' => $mother_full_name]);

        // Merge all date inputs into proper date fields
        $this->mergeDateFields();
    }

    /**
     * Merge date component fields (day, month, year) into single date fields
     */
    private function mergeDateFields(): void
    {
        $dateFields = [
            'date_of_birth',
            'national_card_date_of_issue',
            'civil_status_issue_date',
            'nationality_certificate_authority_issuing_date',
            'housing_card_date_of_issue',
            'scientific_title_date',
            'appointment_date',
            'appointment_ministerial_order_date',
            'appointment_administrative_order_date',
            'appointment_first_initiation_date',
            'job_grade_date',
            'career_stage_date',
            'political_dismissal_duration_from',
            'political_dismissal_duration_to',
            'political_dismissal_order_date',
            'political_dismissal_date_reappointment',
            'political_dismissal_ministerial_reappointment_date',
        ];

        foreach ($dateFields as $field) {
            $year = $this->get($field . '_y');
            $month = $this->get($field . '_m');
            $day = $this->get($field . '_d');

            if ($year || $month || $day) {
                $year = $year ?: null;
                $month = $month ? sprintf('%02d', $month) : null;
                $day = $day ? sprintf('%02d', $day) : null;

                if ($year && $month && $day) {
                    $date = $year . '-' . $month . '-' . $day;
                    $this->merge([$field => $date]);
                }
            }
        }
    }

    /**
     * Generate random string for URL address
     */
    private function get_random_string($length): string
    {
        $array = array_merge(range(0, 9), range('a', 'z'), range('A', 'Z'));
        $text = "";
        $actualLength = rand(22, $length);

        for ($i = 0; $i < $actualLength; $i++) {
            $random = rand(0, count($array) - 1);
            $text .= $array[$random];
        }
        return $text;
    }
}
