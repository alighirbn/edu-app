<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('إضافة فئة وظيفية جديدة') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8">

            {{-- شرح مبسط --}}
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-6 mb-6">
                <div class="flex items-start">
                    <svg class="w-6 h-6 text-blue-600 ml-3 mt-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <div>
                        <h3 class="text-lg font-semibold text-blue-900 mb-2">كيفية الاستخدام</h3>
                        <ol class="text-blue-800 space-y-1 text-sm">
                            <li>1️⃣ أدخل اسم الفئة (مثل: قانوني، تدريسي، إداري)</li>
                            <li>2️⃣ اختر الدرجة الوظيفية</li>
                            <li>3️⃣ أدخل المسميات الوظيفية - كل مسمى في سطر جديد</li>
                            <li>4️⃣ النظام سيُنشئ الفئة والمسميات والقواعد تلقائياً ✨</li>
                        </ol>
                    </div>
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">

                    @if ($errors->any())
                        <div class="mb-6 p-4 bg-red-100 border border-red-400 text-red-700 rounded">
                            <ul class="list-disc list-inside">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('hr.job-categories.store') }}" id="categoryForm">
                        @csrf

                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

                            {{-- القسم الأيمن: معلومات الفئة --}}
                            <div class="space-y-6">
                                <h3 class="text-lg font-semibold text-gray-900 border-b pb-2">معلومات الفئة</h3>

                                {{-- اسم الفئة --}}
                                <div>
                                    <x-input-label for="category_name" :value="__('اسم الفئة')" class="required" />
                                    <x-text-input id="category_name" name="category_name" type="text"
                                        class="mt-1 block w-full" :value="old('category_name')" required
                                        placeholder="مثال: قانوني، تدريسي، إداري، فني" />
                                    <x-input-error :messages="$errors->get('category_name')" class="mt-2" />
                                </div>

                                {{-- الاسم بالإنجليزية (اختياري) --}}
                                <div>
                                    <x-input-label for="category_name_en" :value="__('الاسم بالإنجليزية (اختياري)')" />
                                    <x-text-input id="category_name_en" name="category_name_en" type="text"
                                        class="mt-1 block w-full" :value="old('category_name_en')"
                                        placeholder="Legal, Teaching, Administrative" />
                                    <x-input-error :messages="$errors->get('category_name_en')" class="mt-2" />
                                </div>

                                {{-- الدرجة الوظيفية --}}
                                <div>
                                    <x-input-label for="job_grade_id" :value="__('الدرجة الوظيفية')" class="required" />
                                    <select id="job_grade_id" name="job_grade_id" required
                                        class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                        <option value="">{{ __('اختر الدرجة') }}</option>
                                        @for ($i = 1; $i <= 10; $i++)
                                            <option value="{{ $i }}"
                                                {{ old('job_grade_id') == $i ? 'selected' : '' }}>
                                                {{ __('الدرجة') }} {{ $i }}
                                            </option>
                                        @endfor
                                    </select>
                                    <x-input-error :messages="$errors->get('job_grade_id')" class="mt-2" />
                                </div>

                                {{-- الوصف --}}
                                <div>
                                    <x-input-label for="description" :value="__('وصف الفئة (اختياري)')" />
                                    <textarea id="description" name="description" rows="4"
                                        class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                                        placeholder="معلومات إضافية عن الفئة...">{{ old('description') }}</textarea>
                                    <x-input-error :messages="$errors->get('description')" class="mt-2" />
                                </div>
                            </div>

                            {{-- القسم الأيسر: المسميات الوظيفية --}}
                            <div class="space-y-6">
                                <div class="flex items-center justify-between border-b pb-2">
                                    <h3 class="text-lg font-semibold text-gray-900">المسميات الوظيفية</h3>
                                    <span class="text-sm text-gray-500" id="titleCount">0 مسمى</span>
                                </div>

                                <div>
                                    <x-input-label for="job_titles" class="required">
                                        <span>قائمة المسميات الوظيفية</span>
                                        <span class="text-xs text-gray-500 font-normal mr-2">(كل مسمى في سطر
                                            جديد)</span>
                                    </x-input-label>

                                    <textarea id="job_titles" name="job_titles" rows="15" required
                                        class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm font-mono text-sm"
                                        placeholder="مسمى وظيفي 1
مسمى وظيفي 2
مسمى وظيفي 3
...">{{ old('job_titles') }}</textarea>

                                    <x-input-error :messages="$errors->get('job_titles')" class="mt-2" />

                                    <div class="mt-2 text-xs text-gray-600 space-y-1">
                                        <p>💡 <strong>مثال للمسميات القانونية:</strong></p>
                                        <div class="bg-gray-50 p-2 rounded font-mono">
                                            موظف قانوني مبتدئ<br>
                                            موظف قانوني<br>
                                            موظف قانوني أقدم<br>
                                            رئيس قسم قانوني<br>
                                            مدير دائرة قانونية
                                        </div>
                                    </div>
                                </div>

                                {{-- معاينة مباشرة --}}
                                <div id="preview" class="hidden">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">
                                        <svg class="w-4 h-4 inline ml-1" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z">
                                            </path>
                                        </svg>
                                        معاينة التسلسل
                                    </label>
                                    <div id="previewList"
                                        class="bg-gradient-to-br from-blue-50 to-indigo-50 p-4 rounded-lg border border-blue-200 max-h-64 overflow-y-auto">
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- الأزرار --}}
                        <div class="flex items-center justify-between mt-8 pt-6 border-t">
                            <a href="{{ route('hr.job-categories.index') }}"
                                class="inline-flex items-center px-4 py-2 bg-gray-300 border border-transparent rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-400 transition">
                                <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                                </svg>
                                {{ __('إلغاء') }}
                            </a>

                            <x-primary-button class="px-8 py-3">
                                <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 4v16m8-8H4"></path>
                                </svg>
                                {{ __('حفظ الفئة والمسميات') }}
                            </x-primary-button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            // عداد المسميات والمعاينة المباشرة
            const jobTitlesTextarea = document.getElementById('job_titles');
            const titleCount = document.getElementById('titleCount');
            const preview = document.getElementById('preview');
            const previewList = document.getElementById('previewList');

            jobTitlesTextarea.addEventListener('input', function() {
                const lines = this.value.split('\n').filter(line => line.trim() !== '');
                const count = lines.length;

                titleCount.textContent = count + ' مسمى';

                if (count > 0) {
                    preview.classList.remove('hidden');

                    let html = '<div class="space-y-2">';
                    lines.forEach((line, index) => {
                        const isLast = index === lines.length - 1;
                        html += `
                        <div class="flex items-center">
                            <div class="flex-shrink-0 w-8 h-8 rounded-full bg-blue-600 text-white flex items-center justify-center text-xs font-bold">
                                ${index + 1}
                            </div>
                            <div class="mr-3 flex-1 bg-white p-2 rounded border border-blue-200">
                                <span class="text-sm font-medium">${line.trim()}</span>
                            </div>
                            ${!isLast ? `
                                        <svg class="w-5 h-5 text-blue-400 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                                        </svg>
                                    ` : `
                                        <svg class="w-5 h-5 text-green-600 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                        </svg>
                                    `}
                        </div>
                    `;
                    });
                    html += '</div>';

                    previewList.innerHTML = html;
                } else {
                    preview.classList.add('hidden');
                }
            });

            // تشغيل المعاينة عند التحميل إذا كانت هناك قيمة قديمة
            if (jobTitlesTextarea.value.trim() !== '') {
                jobTitlesTextarea.dispatchEvent(new Event('input'));
            }
        </script>
    @endpush

    <style>
        .required::after {
            content: " *";
            color: #ef4444;
        }
    </style>
</x-app-layout>
