<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('إضافة قاعدة مسمى وظيفي جديدة') }}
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

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <form method="POST" action="{{ route('hr.job-title-rules.store') }}">
                        @csrf

                        <!-- المسمى الوظيفي الحالي -->
                        <div class="mb-6">
                            <x-input-label for="job_title_id" :value="__('المسمى الوظيفي الحالي')" class="required" />
                            <select id="job_title_id" name="job_title_id"
                                class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                                required>
                                <option value="">{{ __('اختر المسمى الوظيفي') }}</option>
                                @foreach ($jobTitles as $jobTitle)
                                    <option value="{{ $jobTitle->id }}"
                                        {{ old('job_title_id') == $jobTitle->id ? 'selected' : '' }}>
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
                                        {{ old('job_grade_id') == $i ? 'selected' : '' }}>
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
                                        {{ old('next_job_title_id') == $jobTitle->id ? 'selected' : '' }}>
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
                                <option value="قانوني" {{ old('job_category') == 'قانوني' ? 'selected' : '' }}>
                                    {{ __('قانوني') }}</option>
                                <option value="تدريسي" {{ old('job_category') == 'تدريسي' ? 'selected' : '' }}>
                                    {{ __('تدريسي') }}</option>
                                <option value="إداري" {{ old('job_category') == 'إداري' ? 'selected' : '' }}>
                                    {{ __('إداري') }}</option>
                                <option value="فني" {{ old('job_category') == 'فني' ? 'selected' : '' }}>
                                    {{ __('فني') }}</option>
                            </select>
                            <p class="mt-1 text-sm text-gray-500">تصنيف الوظيفة (قانوني، تدريسي، إداري، فني)</p>
                        </div>

                        <!-- الحالة -->
                        <div class="mb-6">
                            <label class="flex items-center">
                                <input type="checkbox" name="is_active" value="1"
                                    class="rounded border-gray-300 text-indigo-600 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50"
                                    {{ old('is_active', true) ? 'checked' : '' }}>
                                <span class="mr-2 text-sm text-gray-600">{{ __('قاعدة نشطة') }}</span>
                            </label>
                            <p class="mt-1 text-sm text-gray-500">إذا كانت القاعدة نشطة، سيتم تطبيقها تلقائياً عند
                                الترقية</p>
                        </div>

                        <!-- الملاحظات -->
                        <div class="mb-6">
                            <x-input-label for="notes" :value="__('ملاحظات')" />
                            <textarea id="notes" name="notes" rows="4"
                                class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">{{ old('notes') }}</textarea>
                            <p class="mt-1 text-sm text-gray-500">أي ملاحظات أو معلومات إضافية عن هذه القاعدة</p>
                        </div>

                        <!-- تنبيه -->
                        <div class="mb-6 p-4 bg-blue-50 border border-blue-200 rounded-md">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <svg class="h-5 w-5 text-blue-400" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd"
                                            d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z"
                                            clip-rule="evenodd"></path>
                                    </svg>
                                </div>
                                <div class="mr-3">
                                    <h3 class="text-sm font-medium text-blue-800">ملاحظة مهمة</h3>
                                    <div class="mt-2 text-sm text-blue-700">
                                        <ul class="list-disc list-inside space-y-1">
                                            <li>تأكد من اختيار المسمى الوظيفي الحالي والدرجة بشكل صحيح</li>
                                            <li>يجب أن يكون المسمى التالي من نفس الفئة الوظيفية</li>
                                            <li>لا يمكن إنشاء قاعدة مكررة لنفس المسمى والدرجة</li>
                                            <li>إذا كان هذا آخر مسمى في المسار، اترك "المسمى التالي" فارغاً</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- الأزرار -->
                        <div class="flex items-center justify-end gap-4">
                            <a href="{{ route('hr.job-title-rules.index') }}"
                                class="inline-flex items-center px-4 py-2 bg-gray-300 border border-transparent rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-400 transition">
                                {{ __('إلغاء') }}
                            </a>

                            <x-primary-button>
                                <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M5 13l4 4L19 7"></path>
                                </svg>
                                {{ __('حفظ القاعدة') }}
                            </x-primary-button>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>

    <style>
        .required:after {
            content: " *";
            color: red;
        }
    </style>
</x-app-layout>
