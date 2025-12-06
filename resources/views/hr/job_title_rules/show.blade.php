<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('تفاصيل قاعدة المسمى الوظيفي') }}
            </h2>
            <a href="{{ route('hr.job-title-rules.index') }}"
                class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 transition">
                {{ __('العودة للقائمة') }}
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @if (session('success'))
                <div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded">
                    {{ session('success') }}
                </div>
            @endif

            <!-- معلومات القاعدة الأساسية -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">المعلومات الأساسية</h3>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">المسمى الوظيفي الحالي</label>
                            <p class="mt-1 text-sm text-gray-900">{{ $rule->jobTitle->title ?? 'غير محدد' }}</p>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">الدرجة الوظيفية</label>
                            <p class="mt-1 text-sm text-gray-900">الدرجة {{ $rule->job_grade_id }}</p>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">المسمى الوظيفي التالي</label>
                            <p class="mt-1 text-sm text-gray-900">
                                @if ($rule->nextJobTitle)
                                    {{ $rule->nextJobTitle->title }}
                                @else
                                    <span class="text-gray-500">لا يوجد (نهاية المسار الوظيفي)</span>
                                @endif
                            </p>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">الفئة الوظيفية</label>
                            <p class="mt-1">
                                @if ($rule->job_category == 'قانوني')
                                    <span
                                        class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">
                                        قانوني
                                    </span>
                                @elseif($rule->job_category == 'تدريسي')
                                    <span
                                        class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                        تدريسي
                                    </span>
                                @elseif($rule->job_category == 'إداري')
                                    <span
                                        class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">
                                        إداري
                                    </span>
                                @else
                                    <span
                                        class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-purple-100 text-purple-800">
                                        فني
                                    </span>
                                @endif
                            </p>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">الحالة</label>
                            <p class="mt-1">
                                @if ($rule->is_active)
                                    <span
                                        class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                        نشط
                                    </span>
                                @else
                                    <span
                                        class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">
                                        غير نشط
                                    </span>
                                @endif
                            </p>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700">تاريخ الإنشاء</label>
                            <p class="mt-1 text-sm text-gray-900">{{ $rule->created_at->format('Y-m-d') }}</p>
                        </div>
                    </div>

                    @if ($rule->notes)
                        <div class="mt-6">
                            <label class="block text-sm font-medium text-gray-700">ملاحظات</label>
                            <p class="mt-1 text-sm text-gray-900 bg-gray-50 p-3 rounded">{{ $rule->notes }}</p>
                        </div>
                    @endif
                </div>
            </div>

            <!-- مسار الترقية الكامل -->
            @if ($promotionPath && count($promotionPath) > 0)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">مسار الترقية الكامل</h3>

                        <div class="space-y-4">
                            @foreach ($promotionPath as $index => $step)
                                <div class="flex items-center">
                                    <div
                                        class="flex-shrink-0 w-12 h-12 bg-blue-600 rounded-full flex items-center justify-center text-white font-bold">
                                        {{ $step['grade'] }}
                                    </div>
                                    <div class="mr-4 flex-1">
                                        <div class="text-sm font-medium text-gray-900">{{ $step['title'] }}</div>
                                        <div class="text-xs text-gray-500">الدرجة {{ $step['grade'] }}</div>
                                    </div>
                                    @if ($index < count($promotionPath) - 1)
                                        <div class="flex-shrink-0">
                                            <svg class="w-6 h-6 text-gray-400" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M19 14l-7 7m0 0l-7-7m7 7V3"></path>
                                            </svg>
                                        </div>
                                    @else
                                        <div class="flex-shrink-0">
                                            <span
                                                class="px-3 py-1 bg-green-100 text-green-800 text-xs font-semibold rounded-full">
                                                نهاية المسار
                                            </span>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            <!-- الموظفون الذين ينطبق عليهم -->
            @if (isset($affectedEmployees) && $affectedEmployees->count() > 0)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">الموظفون الذين ينطبق عليهم
                            ({{ $affectedEmployees->count() }})</h3>

                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th
                                            class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            الاسم</th>
                                        <th
                                            class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            الرقم الوظيفي</th>
                                        <th
                                            class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            القسم</th>
                                        <th
                                            class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            تاريخ الترقية القادمة</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach ($affectedEmployees as $employee)
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                {{ $employee->name }}</td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                {{ $employee->employee_number }}</td>
                                            <td class="px-6 py-4 text-sm text-gray-900">
                                                {{ $employee->department->name ?? 'غير محدد' }}</td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                {{ $employee->next_promotion_date ? $employee->next_promotion_date->format('Y-m-d') : 'غير محدد' }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif

            <!-- أزرار الإجراءات -->
            <div class="flex gap-4">
                <a href="{{ route('hr.job-title-rules.edit', $rule->id) }}"
                    class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 transition">
                    <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z">
                        </path>
                    </svg>
                    {{ __('تعديل') }}
                </a>

                <form method="POST" action="{{ route('hr.job-title-rules.destroy', $rule->id) }}" class="inline"
                    onsubmit="return confirm('هل أنت متأكد من حذف هذه القاعدة؟');">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                        class="inline-flex items-center px-4 py-2 bg-red-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-700 transition">
                        <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16">
                            </path>
                        </svg>
                        {{ __('حذف') }}
                    </button>
                </form>
            </div>

        </div>
    </div>
</x-app-layout>
