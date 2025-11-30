<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            تفاصيل استحقاق - {{ $employee->full_name }}
        </h2>
    </x-slot>
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="grid grid-cols-2 gap-6 mb-6">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4">معلومات الموظف</h3>
                        <div class="space-y-2">
                            <p><span class="text-gray-600">رقم الوظيفة:</span> {{ $employee->job_number }}</p>
                            <p><span class="text-gray-600">المسمى:</span> {{ $employee->get_job_title?->job_title }}</p>
                            <p><span class="text-gray-600">الدرجة:</span> {{ $employee->get_job_grade?->job_grade }}</p>
                            <p><span class="text-gray-600">المرحلة:</span> {{ $employee->get_career_stage?->career_stage }}</p>
                            <p><span class="text-gray-600">الشهادة:</span> {{ $employee->get_academic_achievement?->academic_achievement }}</p>
                        </div>
                    </div>
                </div>
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4">حالة الاستحقاق</h3>
                        <div class="space-y-3">
                            <div>
                                <p class="text-sm text-gray-600">العلاوة</p>
                                @if($eligibility['is_eligible_for_allowance'])
                                    <p class="text-green-600 font-bold">✓ مستحق</p>
                                    <p class="text-xs text-gray-500">التاريخ: {{ $employee->next_allowance_date }}</p>
                                @else
                                    <p class="text-gray-500">غير مستحق</p>
                                    <p class="text-xs">المراحل المتبقية: {{ $eligibility['remaining_allowances'] }}</p>
                                @endif
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">الترفيع</p>
                                @if($eligibility['is_eligible_for_promotion'])
                                    <p class="text-green-600 font-bold">✓ مستحق</p>
                                    <p class="text-xs text-gray-500">التاريخ: {{ $employee->next_promotion_date }}</p>
                                @else
                                    <p class="text-gray-500">غير مستحق</p>
                                    <p class="text-xs">السنوات المتبقية: {{ $eligibility['remaining_years_to_promotion'] }}</p>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="flex gap-4">
                @if($eligibility['is_eligible_for_allowance'])
                    <a href="{{ route('hr.promotions.allowance.form', $employee->id) }}" class="px-4 py-2 bg-blue-600 text-white rounded">تنفيذ علاوة</a>
                @endif
                @if($eligibility['is_eligible_for_promotion'])
                    <a href="{{ route('hr.promotions.promotion.form', $employee->id) }}" class="px-4 py-2 bg-green-600 text-white rounded">تنفيذ ترفيع</a>
                @endif
                <a href="{{ route('hr.promotions.recalculate.form', $employee->id) }}" class="px-4 py-2 bg-gray-600 text-white rounded">إعادة الحساب</a>
            </div>
        </div>
    </div>
</x-app-layout>