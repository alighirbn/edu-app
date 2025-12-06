<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('تعديل قاعدة المسمى الوظيفي') }}
            </h2>
            <a href="{{ route('hr.job-title-rules.index') }}"
                class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 transition">
                {{ __('العودة للقائمة') }}
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @if ($errors->any())
                <div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded">
                    <ul class="list-disc list-inside">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if (session('success'))
                <div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded">
                    {{ session('success') }}
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <form method="POST" action="{{ route('hr.job-title-rules.update', $rule->id) }}">
                        @csrf
                        @method('PUT')

                        <!-- المسمى الوظيفي الحالي -->
                        <div class="mb-6">
                            <x-input-label for="job_title_id" :value="__('المسمى الوظيفي الحالي')" class="required" />
                            <select id="job_title_id" name="job_title_id"
                                class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                                required>
                                <option value="">{{ __('اختر المسمى الوظيفي') }}</option>
                                @foreach ($jobTitles as $jobTitle)
                                    <option value="{{ $jobTitle->id }}"
                                        {{ old('job_title_id', $rule->job_title_id) == $jobTitle->id ? 'selected' : '' }}>
                                        {{ $jobTitle->title }}
                                    </option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-sm text-gray-500">المسمى الوظيفي الذي ينطبق عليه هذه القاعدة</p>
                        </div>

                        <!-- الدرجة الوظيفية -->
                        <div class="mb-6">
                            <x-input-label for="job_grade_id" :value="__('الدرجة الوظيفية')" class="required" />
                            <select id="job_grade_id" name="job_grade_id"
                                class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                                required>
                                <option value="">{{ __('اختر الدرجة') }}</option>
                                @for ($i = 1; $i <= 10; $i++)
                                    <option value="{{ $i }}"
                                        {{ old('job_grade_id', $rule->job_grade_id) == $i ? 'selected' : '' }}>
                                        {{ __('الدرجة') }} {{ $i }}
                                    </option>
                                @endfor
                            </select>
                            <p class="mt-1 text-sm text-gray-500">الدرجة الوظيفية الحالية للموظف</p>
                        </div>

                        <!-- المسمى الوظيفي التالي -->
                        <div class="mb-6">
                            <x-input-label for="next_job_title_id" :value="__('المسمى الوظيفي التالي (عند الترقية)')" />
                            <select id="next_job_title_id" name="next_job_title_id"
                                class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                <option value="">{{ __('لا يوجد (نهاية المسار)') }}</option>
                                @foreach ($jobTitles as $jobTitle)
                                    <option value="{{ $jobTitle->id }}"
                                        {{ old('next_job_title_id', $rule->next_job_title_id) == $jobTitle->id ? 'selected' : '' }}>
                                        {{ $jobTitle->title }}
                                    </option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-sm text-gray-500">المسمى الذي سيحصل عليه الموظف بعد الترقية (اتركه
                                فارغاً إذا كان هذا آخر مسمى)</p>
                        </div>

                        <!-- الفئة الوظيفية -->
                        <div class="mb-6">
                            <x-input-label for="job_category" :value="__('الفئة الوظيفية')" class="required" />
                            <select id="job_category" name="job_category"
                                class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                                required>
                                <option value="">{{ __('اختر الفئة') }}</option>
                                <option value="قانوني"
                                    {{ old('job_category', $rule->job_category) == 'قانوني' ? 'selected' : '' }}>
                                    {{ __('قانوني') }}
                                </option>
                                <option value="تدريسي"
                                    {{ old('job_category', $rule->job_category) == 'تدريسي' ? 'selected' : '' }}>
                                    {{ __('تدريسي') }}
                                </option>
                                <option value="إداري"
                                    {{ old('job_category', $rule->job_category) == 'إداري' ? 'selected' : '' }}>
                                    {{ __('إداري') }}
                                </option>
                                <option value="فني"
                                    {{ old('job_category', $rule->job_category) == 'فني' ? 'selected' : '' }}>
                                    {{ __('فني') }}
                                </option>
                            </select>
                            <p class="mt-1 text-sm text-gray-500">تصنيف الوظيفة (قانوني، تدريسي، إداري، فني)</p>
                        </div>

                        <!-- الحالة -->
                        <div class="mb-6">
                            <label class="flex items-center">
                                <input type="checkbox" name="is_active" value="1"
                                    class="rounded border-gray-300 text-indigo-600 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50"
                                    {{ old('is_active', $rule->is_active) ? 'checked' : '' }}>
                                <span class="mr-2 text-sm text-gray-600">{{ __('قاعدة نشطة') }}</span>
                            </label>
                            <p class="mt-1 text-sm text-gray-500">إذا كانت القاعدة نشطة، سيتم تطبيقها تلقائياً عند
                                الترقية</p>
                        </div>

                        <!-- الملاحظات -->
                        <div class="mb-6">
                            <x-input-label for="notes" :value="__('ملاحظات')" />
                            <textarea id="notes" name="notes" rows="4"
                                class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">{{ old('notes', $rule->notes) }}</textarea>
                            <p class="mt-1 text-sm text-gray-500">أي ملاحظات أو معلومات إضافية عن هذه القاعدة</p>
                        </div>

                        <!-- معلومات إضافية -->
                        <div class="mb-6 p-4 bg-gray-50 border border-gray-200 rounded-md">
                            <h4 class="text-sm font-semibold text-gray-700 mb-2">معلومات القاعدة</h4>
                            <div class="grid grid-cols-2 gap-4 text-sm text-gray-600">
                                <div>
                                    <span class="font-medium">تاريخ الإنشاء:</span>
                                    {{ $rule->created_at->format('Y-m-d H:i') }}
                                </div>
                                <div>
                                    <span class="font-medium">آخر تحديث:</span>
                                    {{ $rule->updated_at->format('Y-m-d H:i') }}
                                </div>
                            </div>
                        </div>

                        <!-- تنبيه -->
                        <div class="mb-6 p-4 bg-yellow-50 border border-yellow-200 rounded-md">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <svg class="h-5 w-5 text-yellow-400" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd"
                                            d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z"
                                            clip-rule="evenodd"></path>
                                    </svg>
                                </div>
                                <div class="mr-3">
                                    <h3 class="text-sm font-medium text-yellow-800">تنبيه</h3>
                                    <div class="mt-2 text-sm text-yellow-700">
                                        <ul class="list-disc list-inside space-y-1">
                                            <li>تعديل هذه القاعدة سيؤثر على جميع الترقيات المستقبلية</li>
                                            <li>تأكد من صحة البيانات قبل الحفظ</li>
                                            <li>في حال تعطيل القاعدة، لن يتم تطبيقها تلقائياً</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- الأزرار -->
                        <div class="flex items-center justify-between">
                            <div class="flex gap-4">
                                <a href="{{ route('hr.job-title-rules.index') }}"
                                    class="inline-flex items-center px-4 py-2 bg-gray-300 border border-transparent rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-400 transition">
                                    {{ __('إلغاء') }}
                                </a>

                                <x-primary-button>
                                    <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M5 13l4 4L19 7"></path>
                                    </svg>
                                    {{ __('حفظ التعديلات') }}
                                </x-primary-button>
                            </div>

                            <a href="{{ route('hr.job-title-rules.show', $rule->id) }}"
                                class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 transition">
                                <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z">
                                    </path>
                                </svg>
                                {{ __('عرض التفاصيل') }}
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- معاينة مسار الترقية -->
            @if ($promotionPath && count($promotionPath) > 0)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mt-6">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">مسار الترقية الكامل (معاينة)</h3>

                        <div class="space-y-4">
                            @foreach ($promotionPath as $index => $step)
                                <div
                                    class="flex items-center {{ $step['is_current'] ? 'bg-blue-50 p-3 rounded' : '' }}">
                                    <div
                                        class="flex-shrink-0 w-12 h-12 {{ $step['is_current'] ? 'bg-blue-600' : 'bg-gray-400' }} rounded-full flex items-center justify-center text-white font-bold">
                                        {{ $step['grade'] }}
                                    </div>
                                    <div class="mr-4 flex-1">
                                        <div class="text-sm font-medium text-gray-900">
                                            {{ $step['title'] }}
                                            @if ($step['is_current'])
                                                <span
                                                    class="mr-2 px-2 py-1 bg-blue-100 text-blue-800 text-xs rounded-full">القاعدة
                                                    الحالية</span>
                                            @endif
                                        </div>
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

        </div>
    </div>

    <style>
        .required:after {
            content: " *";
            color: red;
        }
    </style>
</x-app-layout>
