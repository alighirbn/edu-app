{{-- بطاقة الموظف (المعلومات المؤثرة على الراتب) --}}
<div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
    <div class="p-6">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4 border-b pb-2">
            <h3 class="text-lg font-semibold">
                {{ $employee->full_name }}
                <span class="text-sm text-gray-500">({{ $employee->job_number }})</span>
            </h3>
            @can('employee-update')
                <a href="{{ route('payroll.employee_edit', $employee->url_address) }}" class="text-sm text-blue-600 hover:text-blue-900">
                    تعديل البيانات المالية للموظف
                </a>
            @endcan
        </div>
        @php
            $info = [
                'جهة الراتب' => $employee->payroll_facility->name ?? '—',
                'القاطع' => $employee->payroll_facility->get_main_section_id->main_sections ?? '—',
                'العنوان الوظيفي' => $employee->get_job_title->job_title ?? '—',
                'الدرجة / المرحلة' => ($employee->get_job_grade->job_grade ?? '—') . ' / ' . ($employee->get_career_stage->career_stage ?? '—'),
                'نوع التوظيف' => $employee->get_contract_type->contract_type ?? '—',
                'الشهادة' => $employee->get_academic_achievement->academic_achievement ?? '—',
                'المنصب' => $employee->get_assignment_type->assignment_type ?? '—',
                'الحالة الزوجية / الأطفال' => ($employee->get_marital_status->marital_status ?? '—') . ' / ' . ($employee->get_children_count->children_count ?? '—'),
            ];
        @endphp
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
            @foreach ($info as $label => $value)
                <div>
                    <div class="text-xs text-gray-500">{{ $label }}</div>
                    <div class="font-medium text-gray-900">{{ $value }}</div>
                </div>
            @endforeach
        </div>
    </div>
</div>
