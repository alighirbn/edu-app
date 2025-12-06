<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('تفاصيل قاعدة المسمى الوظيفي') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <div class="flex justify-between items-center mb-6">
                        <h3 class="text-lg font-semibold">المعلومات الأساسية</h3>
                        <div class="space-x-2 space-x-reverse">
                            <a href="{{ route('hr.job-title-rules.edit', $rule->id) }}"
                                class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700">
                                تعديل
                            </a>
                            <a href="{{ route('hr.job-title-rules.index') }}"
                                class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                                رجوع
                            </a>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">المسمى الوظيفي الحالي</label>
                            <p class="text-lg font-semibold text-gray-900">
                                {{-- ✅ استخدام job_title بدلاً من title --}}
                                {{ $rule->currentJobTitle->job_title ?? 'غير محدد' }}
                            </p>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">الدرجة الوظيفية</label>
                            <p class="text-lg font-semibold text-gray-900">
                                {{ $rule->job_grade_id }}
                            </p>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">المسمى الوظيفي التالي</label>
                            <p class="text-lg font-semibold text-gray-900">
                                {{-- ✅ استخدام job_title بدلاً من title --}}
                                {{ $rule->nextJobTitle->job_title ?? 'لا يوجد (نهاية المسار)' }}
                            </p>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">الفئة الوظيفية</label>
                            <p class="text-lg">
                                @if ($rule->job_category)
                                    <span
                                        class="px-3 py-1 inline-flex text-sm leading-5 font-semibold rounded-full 
                                        @if ($rule->job_category == 'قانوني') bg-blue-100 text-blue-800
                                        @elseif($rule->job_category == 'تدريسي') bg-green-100 text-green-800
                                        @elseif($rule->job_category == 'إداري') bg-yellow-100 text-yellow-800
                                        @else bg-purple-100 text-purple-800 @endif">
                                        {{ $rule->job_category }}
                                    </span>
                                @else
                                    <span class="text-gray-500">غير محدد</span>
                                @endif
                            </p>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">الحالة</label>
                            <p>
                                @if ($rule->is_active)
                                    <span
                                        class="px-3 py-1 inline-flex text-sm leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                        نشط
                                    </span>
                                @else
                                    <span
                                        class="px-3 py-1 inline-flex text-sm leading-5 font-semibold rounded-full bg-red-100 text-red-800">
                                        غير نشط
                                    </span>
                                @endif
                            </p>
                        </div>

                        @if ($rule->notes)
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700 mb-2">ملاحظات</label>
                                <p class="text-gray-900 bg-gray-50 p-4 rounded-lg">{{ $rule->notes }}</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- ✅ مسار الترفيع الكامل --}}
            @if ($promotionPath && count($promotionPath) > 0)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4">مسار الترفيع الكامل</h3>

                        <div class="space-y-4">
                            @foreach ($promotionPath as $index => $step)
                                <div class="flex items-center">
                                    <div class="flex-1 bg-gray-50 p-4 rounded-lg border border-gray-200">
                                        <div class="flex justify-between items-center">
                                            <div>
                                                <span class="text-xs text-gray-500">المرحلة {{ $index + 1 }}</span>
                                                <p class="font-semibold text-gray-900">
                                                    {{-- ✅ الوصول الصحيح للبيانات --}}
                                                    {{ $step['current_job_title']->job_title ?? 'غير محدد' }}
                                                </p>
                                            </div>
                                            <div class="text-center">
                                                <span class="text-xs text-gray-500">الدرجة</span>
                                                <p class="font-semibold text-blue-600">{{ $step['job_grade'] }}</p>
                                            </div>
                                        </div>
                                    </div>

                                    @if ($step['next_job_title'])
                                        <div class="px-4">
                                            <svg class="w-6 h-6 text-gray-400" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M15 19l-7-7 7-7"></path>
                                            </svg>
                                        </div>

                                        <div class="flex-1 bg-blue-50 p-4 rounded-lg border border-blue-200">
                                            <div>
                                                <span class="text-xs text-blue-600">التالي</span>
                                                <p class="font-semibold text-gray-900">
                                                    {{-- ✅ الوصول الصحيح للبيانات --}}
                                                    {{ $step['next_job_title']->job_title }}
                                                </p>
                                            </div>
                                        </div>
                                    @else
                                        <div class="px-4">
                                            <svg class="w-6 h-6 text-gray-400" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M5 13l4 4L19 7"></path>
                                            </svg>
                                        </div>

                                        <div class="flex-1 bg-green-50 p-4 rounded-lg border border-green-200">
                                            <p class="font-semibold text-green-700">نهاية المسار الوظيفي</p>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

        </div>
    </div>
</x-app-layout>
