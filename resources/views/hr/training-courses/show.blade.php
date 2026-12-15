<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                الدورة: {{ $course->course_name }}
            </h2>
            <div class="flex items-center gap-2">
                @can('hr-training-courses-edit')
                    <a href="{{ route('hr.training-courses.edit', $course->id) }}"
                       class="px-4 py-2 bg-yellow-500 text-white rounded-md hover:bg-yellow-600">
                        تعديل الدورة والموظفين
                    </a>
                @endcan
                <a href="{{ route('hr.training-courses.index') }}"
                   class="px-4 py-2 bg-gray-600 text-white rounded-md hover:bg-gray-700">
                    ← العودة للقائمة
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-12" dir="rtl">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">

            {{-- معلومات الدورة --}}
            <div class="bg-white rounded-lg shadow p-6">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                    <div>
                        <div class="text-gray-500">رمز الدورة</div>
                        <div class="font-semibold text-gray-900 font-mono">{{ $course->course_code }}</div>
                    </div>
                    <div>
                        <div class="text-gray-500">الجهة المانحة</div>
                        <div class="font-semibold text-gray-900">{{ $course->provider ?? '-' }}</div>
                    </div>
                    <div>
                        <div class="text-gray-500">المدة</div>
                        <div class="font-semibold text-gray-900">{{ $course->duration_hours ? $course->duration_hours . ' ساعة' : '-' }}</div>
                    </div>
                    <div>
                        <div class="text-gray-500">من</div>
                        <div class="font-semibold text-gray-900">{{ $course->start_date?->format('Y-m-d') ?? '-' }}</div>
                    </div>
                    <div>
                        <div class="text-gray-500">إلى</div>
                        <div class="font-semibold text-gray-900">{{ $course->end_date?->format('Y-m-d') ?? '-' }}</div>
                    </div>
                    <div>
                        <div class="text-gray-500">الحالة</div>
                        <div class="font-semibold text-gray-900">
                            {{ ['active' => 'نشطة', 'inactive' => 'غير نشطة', 'completed' => 'منتهية'][$course->status] ?? $course->status }}
                        </div>
                    </div>
                </div>
                @if($course->description)
                    <p class="mt-4 text-sm text-gray-700">{{ $course->description }}</p>
                @endif
            </div>

            {{-- الموظفون المشاركون --}}
            <div class="bg-white rounded-lg shadow overflow-hidden">
                <div class="px-6 py-4 border-b bg-gray-800 flex justify-between items-center">
                    <h5 class="font-semibold text-white">الموظفون المشاركون ({{ $employees->count() }})</h5>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500">#</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500">الاسم</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500">الرقم الوظيفي</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500">العنوان الوظيفي</th>
                                <th class="px-4 py-3 text-right text-xs font-medium text-gray-500">تاريخ الإتمام</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse($employees as $index => $employee)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3 text-gray-900">{{ $index + 1 }}</td>
                                    <td class="px-4 py-3">
                                        @can('hr-employee-details-show')
                                            <a href="{{ route('hr.employee-details.show', $employee->id) }}" class="text-blue-600 hover:text-blue-800">
                                                {{ $employee->full_name }}
                                            </a>
                                        @else
                                            {{ $employee->full_name }}
                                        @endcan
                                    </td>
                                    <td class="px-4 py-3 text-gray-700">{{ $employee->job_number ?? '-' }}</td>
                                    <td class="px-4 py-3 text-gray-700">{{ $employee->jobTitle?->job_title ?? '-' }}</td>
                                    <td class="px-4 py-3">
                                        @if($employee->pivot->completion_date)
                                            {{ \Carbon\Carbon::parse($employee->pivot->completion_date)->format('Y-m-d') }}
                                        @else
                                            <span class="text-red-600 text-xs">بدون تاريخ (ما تنحسب للترفيع)</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center text-gray-500">لا يوجد موظفون مسجلون بهذه الدورة</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
