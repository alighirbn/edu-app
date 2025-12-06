<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('تعديل قاعدة المسمى الوظيفي') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">

                    @if ($errors->any())
                        <div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded">
                            <ul class="list-disc list-inside">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('hr.job-title-rules.update', $rule->id) }}">
                        @csrf
                        @method('PUT')

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            {{-- المسمى الوظيفي الحالي --}}
                            <div>
                                <x-input-label for="job_title_id" :value="__('المسمى الوظيفي الحالي')" />
                                <select id="job_title_id" name="job_title_id" required
                                    class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                    <option value="">{{ __('اختر المسمى الوظيفي') }}</option>
                                    @foreach ($jobTitles as $jobTitle)
                                        <option value="{{ $jobTitle->id }}"
                                            {{ old('job_title_id', $rule->job_title_id) == $jobTitle->id ? 'selected' : '' }}>
                                            {{-- ✅ استخدام job_title بدلاً من title --}}
                                            {{ $jobTitle->job_title }}
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('job_title_id')" class="mt-2" />
                            </div>

                            {{-- الدرجة الوظيفية --}}
                            <div>
                                <x-input-label for="job_grade_id" :value="__('الدرجة الوظيفية')" />
                                <select id="job_grade_id" name="job_grade_id" required
                                    class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                    <option value="">{{ __('اختر الدرجة') }}</option>
                                    @for ($i = 1; $i <= 10; $i++)
                                        <option value="{{ $i }}"
                                            {{ old('job_grade_id', $rule->job_grade_id) == $i ? 'selected' : '' }}>
                                            {{ __('الدرجة') }} {{ $i }}
                                        </option>
                                    @endfor
                                </select>
                                <x-input-error :messages="$errors->get('job_grade_id')" class="mt-2" />
                            </div>

                            {{-- المسمى الوظيفي التالي --}}
                            <div>
                                <x-input-label for="next_job_title_id" :value="__('المسمى الوظيفي التالي')" />
                                <select id="next_job_title_id" name="next_job_title_id"
                                    class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                    <option value="">{{ __('لا يوجد (نهاية المسار)') }}</option>
                                    @foreach ($jobTitles as $jobTitle)
                                        <option value="{{ $jobTitle->id }}"
                                            {{ old('next_job_title_id', $rule->next_job_title_id) == $jobTitle->id ? 'selected' : '' }}>
                                            {{-- ✅ استخدام job_title بدلاً من title --}}
                                            {{ $jobTitle->job_title }}
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('next_job_title_id')" class="mt-2" />
                                <p class="mt-1 text-xs text-gray-500">اترك فارغاً إذا كان هذا آخر مسمى في المسار الوظيفي
                                </p>
                            </div>

                            {{-- الفئة الوظيفية --}}
                            <div>
                                <x-input-label for="job_category" :value="__('الفئة الوظيفية')" />
                                <select id="job_category" name="job_category"
                                    class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                    <option value="">{{ __('غير محدد') }}</option>
                                    <option value="قانوني"
                                        {{ old('job_category', $rule->job_category) == 'قانوني' ? 'selected' : '' }}>
                                        {{ __('قانوني') }}</option>
                                    <option value="تدريسي"
                                        {{ old('job_category', $rule->job_category) == 'تدريسي' ? 'selected' : '' }}>
                                        {{ __('تدريسي') }}</option>
                                    <option value="إداري"
                                        {{ old('job_category', $rule->job_category) == 'إداري' ? 'selected' : '' }}>
                                        {{ __('إداري') }}</option>
                                    <option value="فني"
                                        {{ old('job_category', $rule->job_category) == 'فني' ? 'selected' : '' }}>
                                        {{ __('فني') }}</option>
                                </select>
                                <x-input-error :messages="$errors->get('job_category')" class="mt-2" />
                            </div>

                            {{-- الحالة --}}
                            <div class="md:col-span-2">
                                <label class="flex items-center">
                                    <input type="checkbox" name="is_active" value="1"
                                        {{ old('is_active', $rule->is_active) ? 'checked' : '' }}
                                        class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                                    <span class="mr-2 text-sm text-gray-600">{{ __('القاعدة نشطة') }}</span>
                                </label>
                                <x-input-error :messages="$errors->get('is_active')" class="mt-2" />
                            </div>

                            {{-- الملاحظات --}}
                            <div class="md:col-span-2">
                                <x-input-label for="notes" :value="__('ملاحظات')" />
                                <textarea id="notes" name="notes" rows="4"
                                    class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">{{ old('notes', $rule->notes) }}</textarea>
                                <x-input-error :messages="$errors->get('notes')" class="mt-2" />
                            </div>
                        </div>

                        <div class="flex items-center justify-end mt-6 gap-3">
                            <a href="{{ route('hr.job-title-rules.index') }}"
                                class="inline-flex items-center px-4 py-2 bg-gray-300 border border-transparent rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-400 transition">
                                {{ __('إلغاء') }}
                            </a>

                            <x-primary-button>
                                {{ __('حفظ التعديلات') }}
                            </x-primary-button>
                        </div>
                    </form>

                </div>
            </div>

            {{-- ✅ معاينة المسار الحالي (اختياري) --}}
            @if ($rule->currentJobTitle && $rule->nextJobTitle)
                <div class="mt-6 bg-blue-50 overflow-hidden shadow-sm sm:rounded-lg border border-blue-200">
                    <div class="p-6">
                        <h3 class="text-sm font-semibold text-blue-800 mb-3">المسار الحالي</h3>
                        <div class="flex items-center gap-4">
                            <div class="flex-1 bg-white p-3 rounded border border-blue-300">
                                <p class="text-xs text-gray-500">من</p>
                                <p class="font-semibold">{{ $rule->currentJobTitle->job_title }}</p>
                                <p class="text-xs text-gray-600">الدرجة {{ $rule->job_grade_id }}</p>
                            </div>
                            <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M15 19l-7-7 7-7"></path>
                            </svg>
                            <div class="flex-1 bg-white p-3 rounded border border-blue-300">
                                <p class="text-xs text-gray-500">إلى</p>
                                <p class="font-semibold">{{ $rule->nextJobTitle->job_title }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

        </div>
    </div>
</x-app-layout>
