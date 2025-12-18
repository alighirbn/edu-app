<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                تفاصيل التسريع - {{ $employee->full_name }}
            </h2>
            <a href="{{ route('hr.acceleration.index') }}" class="px-4 py-2 bg-gray-600 text-white rounded-md hover:bg-gray-700 text-sm">
                العودة
            </a>
        </div>
    </x-slot>

    <div class="py-12" dir="rtl">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            {{-- معلومات الموظف --}}
            <div class="bg-white rounded-lg shadow mb-6 p-6">
                <h3 class="text-lg font-bold text-gray-800 mb-4 border-b pb-2">معلومات الموظف</h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <div class="text-sm text-gray-600">الرقم الوظيفي</div>
                        <div class="font-semibold text-gray-800">{{ $employee->job_number }}</div>
                    </div>
                    <div>
                        <div class="text-sm text-gray-600">الاسم الكامل</div>
                        <div class="font-semibold text-gray-800">{{ $employee->full_name }}</div>
                    </div>
                    <div>
                        <div class="text-sm text-gray-600">المؤهل العلمي</div>
                        <div class="font-semibold text-gray-800">
                            @if($employee->academicPlacementOrderDetail)
                                {{ $employee->academicPlacementOrderDetail->qualificationDetail->qualification->name ?? 'غير محدد' }}
                            @else
                                غير محدد
                            @endif
                        </div>
                    </div>
                    <div>
                        <div class="text-sm text-gray-600">الدرجة الحالية</div>
                        <div class="font-semibold text-gray-800">
                            {{ $result['current_job_grade'] ?? 'غير محدد' }} / {{ $result['current_career_stage'] ?? 'غير محدد' }}
                        </div>
                    </div>
                    <div>
                        <div class="text-sm text-gray-600">الراتب الحالي</div>
                        <div class="font-semibold text-gray-800">
                            {{ number_format($result['current_salary'] ?? 0) }} دينار
                        </div>
                    </div>
                    <div>
                        <div class="text-sm text-gray-600">تاريخ التعيين</div>
                        <div class="font-semibold text-gray-800">
                            @if($employee->academicPlacementOrderDetail)
                                {{ $employee->academicPlacementOrderDetail->effective_date?->format('Y-m-d') ?? 'غير محدد' }}
                            @else
                                غير محدد
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- إحصائيات التسريع --}}
            @if($result['has_acceleration'])
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                <div class="bg-white rounded-lg shadow p-4">
                    <div class="text-sm text-gray-600">إجمالي الخطوات</div>
                    <div class="text-2xl font-bold text-gray-800">{{ $result['total_accelerations'] }}</div>
                </div>
                <div class="bg-yellow-50 rounded-lg shadow p-4">
                    <div class="text-sm text-yellow-800">خطوات معلقة</div>
                    <div class="text-2xl font-bold text-yellow-600">{{ $result['pending_count'] }}</div>
                </div>
                <div class="bg-blue-50 rounded-lg shadow p-4">
                    <div class="text-sm text-blue-800">خطوات مستحقة</div>
                    <div class="text-2xl font-bold text-blue-600">{{ $result['eligible_count'] }}</div>
                </div>
                <div class="bg-green-50 rounded-lg shadow p-4">
                    <div class="text-sm text-green-800">خطوات منفذة</div>
                    <div class="text-2xl font-bold text-green-600">{{ $result['executed_count'] }}</div>
                </div>
            </div>

            {{-- جدول خطوات التسريع --}}
            <div class="bg-white rounded-lg shadow overflow-hidden">
                <div class="px-6 py-4 border-b bg-gray-800">
                    <h5 class="font-semibold text-white">خطوات التسريع</h5>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">الخطوة</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">من</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">إلى</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">الراتب من</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">الراتب إلى</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">تاريخ الاستحقاق</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">الدورة التدريبية</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">الحالة</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">تاريخ التنفيذ</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @foreach($accelerations as $acceleration)
                            <tr class="hover:bg-gray-50 {{ $acceleration->status === 'executed' ? 'bg-green-50' : '' }}">
                                <td class="px-4 py-3 text-center">
                                    <span class="inline-flex items-center justify-center w-10 h-10 rounded-full
                                        {{ $acceleration->status === 'executed' ? 'bg-green-100 text-green-800' :
                                           ($acceleration->status === 'eligible' ? 'bg-blue-100 text-blue-800' : 'bg-purple-100 text-purple-800') }}
                                        font-bold text-lg">
                                        {{ $acceleration->acceleration_step }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-gray-800">
                                        {{ $acceleration->fromJobGrade?->name ?? $acceleration->from_job_grade }}
                                    </div>
                                    <div class="text-xs text-gray-500">
                                        المرحلة: {{ $acceleration->fromCareerStage?->name ?? $acceleration->from_career_stage }}
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-green-700">
                                        {{ $acceleration->toJobGrade?->name ?? $acceleration->to_job_grade }}
                                    </div>
                                    <div class="text-xs text-gray-500">
                                        المرحلة: {{ $acceleration->toCareerStage?->name ?? $acceleration->to_career_stage }}
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-gray-700">
                                        {{ number_format($acceleration->from_salary) }}
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-green-600">
                                        {{ number_format($acceleration->to_salary) }}
                                    </div>
                                    <div class="text-xs text-gray-500">
                                        الزيادة: {{ number_format($acceleration->to_salary - $acceleration->from_salary) }}
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium">{{ $acceleration->eligibility_date->format('Y-m-d') }}</div>
                                    @if($acceleration->eligibility_date <= now())
                                        <div class="text-xs text-green-600">✓ حان الموعد</div>
                                    @else
                                        <div class="text-xs text-gray-500">بعد {{ $acceleration->eligibility_date->diffForHumans() }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if($acceleration->training_course_completed)
                                        <div class="flex items-center text-green-600">
                                            <i class="fas fa-check-circle ml-1"></i>
                                            <span class="text-xs font-semibold">مكتملة</span>
                                        </div>
                                        @if($acceleration->trainingCourse)
                                            <div class="text-xs text-gray-600 mt-1">
                                                {{ $acceleration->trainingCourse->course_name }}
                                            </div>
                                            <div class="text-xs text-gray-500">
                                                {{ $acceleration->training_completed_at?->format('Y-m-d') }}
                                            </div>
                                        @endif
                                    @else
                                        <div class="flex items-center text-red-600">
                                            <i class="fas fa-times-circle ml-1"></i>
                                            <span class="text-xs font-semibold">غير مكتملة</span>
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if($acceleration->status === 'executed')
                                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800">
                                            ✓ منفذة
                                        </span>
                                    @elseif($acceleration->status === 'eligible')
                                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                                            ⚡ مستحقة
                                        </span>
                                    @elseif($acceleration->status === 'pending')
                                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-800">
                                            ⏳ معلقة
                                        </span>
                                    @else
                                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-800">
                                            {{ $acceleration->status }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if($acceleration->executed_at)
                                        <div class="font-medium text-green-700">
                                            {{ $acceleration->executed_at->format('Y-m-d') }}
                                        </div>
                                        <div class="text-xs text-gray-500">
                                            {{ $acceleration->executed_at->diffForHumans() }}
                                        </div>
                                    @else
                                        <div class="text-xs text-gray-400">لم تنفذ بعد</div>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- معلومات إضافية --}}
            <div class="mt-6 bg-blue-50 border-r-4 border-blue-400 p-4 rounded">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <i class="fas fa-info-circle text-blue-400 text-xl"></i>
                    </div>
                    <div class="mr-3">
                        <h3 class="text-sm font-medium text-blue-800">ملاحظات حول التسريع</h3>
                        <div class="mt-2 text-sm text-blue-700">
                            <ul class="list-disc pr-5 space-y-1">
                                <li>التسريع يتم وفق قرار رقم (103) لسنة 2017</li>
                                <li>يجب إكمال الدورة التدريبية قبل تنفيذ كل خطوة</li>
                                <li>كل خطوة تستحق بعد سنة واحدة من الخطوة السابقة</li>
                                <li>تنتهي عملية التسريع عند الوصول للدرجة {{ $result['target_job_grade'] ?? 'غير محدد' }}</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            @endif

        </div>
    </div>
</x-app-layout>
