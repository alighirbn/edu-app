<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('إضافة فئة وظيفية جديدة مع المسميات') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            {{-- دليل الاستخدام التفاعلي --}}
            <div
                class="bg-gradient-to-r from-blue-50 to-indigo-50 border-2 border-blue-200 rounded-lg p-6 mb-6 shadow-lg">
                <div class="flex items-start">
                    <div class="flex-shrink-0">
                        <div class="w-12 h-12 bg-blue-600 rounded-full flex items-center justify-center">
                            <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                    </div>
                    <div class="mr-4 flex-1">
                        <h3 class="text-lg font-bold text-blue-900 mb-3">📋 دليل الاستخدام السريع</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                            <div class="bg-white p-3 rounded-lg border border-blue-200">
                                <div class="flex items-center mb-2">
                                    <span
                                        class="w-6 h-6 bg-blue-600 text-white rounded-full flex items-center justify-center text-xs font-bold mr-2">1</span>
                                    <span class="font-semibold text-blue-900">معلومات الفئة</span>
                                </div>
                                <p class="text-gray-700 text-xs">أدخل اسم الفئة (مثل: قانوني، تدريسي، طبي، هندسي)
                                </p>
                            </div>

                            <div class="bg-white p-3 rounded-lg border border-blue-200">
                                <div class="flex items-center mb-2">
                                    <span
                                        class="w-6 h-6 bg-blue-600 text-white rounded-full flex items-center justify-center text-xs font-bold mr-2">2</span>
                                    <span class="font-semibold text-blue-900">اختر الدرجة الأساسية</span>
                                </div>
                                <p class="text-gray-700 text-xs">حدد الدرجة الوظيفية التي تبدأ منها هذه الفئة</p>
                            </div>

                            <div class="bg-white p-3 rounded-lg border border-blue-200">
                                <div class="flex items-center mb-2">
                                    <span
                                        class="w-6 h-6 bg-blue-600 text-white rounded-full flex items-center justify-center text-xs font-bold mr-2">3</span>
                                    <span class="font-semibold text-blue-900">المسميات الوظيفية</span>
                                </div>
                                <p class="text-gray-700 text-xs">أدخل كل مسمى في سطر جديد، من الأدنى للأعلى</p>
                            </div>

                            <div class="bg-white p-3 rounded-lg border border-blue-200">
                                <div class="flex items-center mb-2">
                                    <span
                                        class="w-6 h-6 bg-green-600 text-white rounded-full flex items-center justify-center text-xs font-bold mr-2">✓</span>
                                    <span class="font-semibold text-blue-900">النظام التلقائي</span>
                                </div>
                                <p class="text-gray-700 text-xs">سيتم إنشاء الفئة والمسميات والقواعد تلقائياً ✨</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- رسائل الأخطاء --}}
            @if ($errors->any())
                <div class="mb-6 bg-red-50 border-l-4 border-red-400 p-4 rounded-lg shadow">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <svg class="h-5 w-5 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                        <div class="mr-3">
                            <h3 class="text-sm font-medium text-red-800">يرجى تصحيح الأخطاء التالية:</h3>
                            <ul class="mt-2 text-sm text-red-700 list-disc list-inside">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
            @endif

            {{-- نموذج الإضافة --}}
            <form method="POST" action="{{ route('hr.job-categories.store') }}" id="categoryForm">
                @csrf

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

                    {{-- القسم الأيمن: معلومات الفئة --}}
                    <div class="bg-white overflow-hidden shadow-lg sm:rounded-lg">
                        <div class="bg-gradient-to-r from-blue-600 to-indigo-600 px-6 py-4">
                            <h3 class="text-lg font-bold text-white flex items-center">
                                <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                                    </path>
                                </svg>
                                معلومات الفئة الوظيفية
                            </h3>
                        </div>

                        <div class="p-6 space-y-6">
                            {{-- اسم الفئة --}}
                            <div>
                                <x-input-label for="category_name" class="required flex items-center">
                                    <svg class="w-4 h-4 ml-1 text-blue-600" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z">
                                        </path>
                                    </svg>
                                    {{ __('اسم الفئة') }}
                                </x-input-label>
                                <x-text-input id="category_name" name="category_name" type="text"
                                    class="mt-2 block w-full text-lg" :value="old('category_name')" required
                                    placeholder="مثال: قانوني، تدريسي، طبي، هندسي" />
                                <x-input-error :messages="$errors->get('category_name')" class="mt-2" />
                                <p class="mt-1 text-xs text-gray-500">💡 استخدم اسماً واضحاً يعبر عن طبيعة الوظائف</p>
                            </div>

                            {{-- الاسم بالإنجليزية --}}
                            <div>
                                <x-input-label for="category_name_en" class="flex items-center">
                                    <svg class="w-4 h-4 ml-1 text-gray-600" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M3 5h12M9 3v2m1.048 9.5A18.022 18.022 0 016.412 9m6.088 9h7M11 21l5-10 5 10M12.751 5C11.783 10.77 8.07 15.61 3 18.129">
                                        </path>
                                    </svg>
                                    {{ __('الاسم بالإنجليزية (اختياري)') }}
                                </x-input-label>
                                <x-text-input id="category_name_en" name="category_name_en" type="text"
                                    class="mt-2 block w-full" :value="old('category_name_en')"
                                    placeholder="Legal, Teaching, Medical, Engineering" />
                                <x-input-error :messages="$errors->get('category_name_en')" class="mt-2" />
                            </div>

                            {{-- الدرجة الوظيفية --}}
                            <div>
                                <x-input-label for="job_grade_id" class="required flex items-center">
                                    <svg class="w-4 h-4 ml-1 text-blue-600" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                                    </svg>
                                    {{ __('الدرجة الوظيفية الأساسية') }}
                                </x-input-label>
                                <select id="job_grade_id" name="job_grade_id" required
                                    class="block mt-2 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-lg">
                                    <option value="">{{ __('اختر الدرجة') }}</option>
                                    @for ($i = 10; $i >= 1; $i--)
                                        <option value="{{ $i }}"
                                            {{ old('job_grade_id') == $i ? 'selected' : '' }}>
                                            {{ __('الدرجة') }} {{ $i }}
                                        </option>
                                    @endfor
                                </select>
                                <x-input-error :messages="$errors->get('job_grade_id')" class="mt-2" />
                                <p class="mt-1 text-xs text-gray-500">⚡ هذه هي الدرجة التي تبدأ منها المسميات</p>
                            </div>

                            {{-- الوصف --}}
                            <div>
                                <x-input-label for="description" class="flex items-center">
                                    <svg class="w-4 h-4 ml-1 text-gray-600" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M4 6h16M4 12h16M4 18h7"></path>
                                    </svg>
                                    {{ __('وصف الفئة (اختياري)') }}
                                </x-input-label>
                                <textarea id="description" name="description" rows="4"
                                    class="block mt-2 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"
                                    placeholder="أدخل وصفاً مختصراً عن هذه الفئة الوظيفية...">{{ old('description') }}</textarea>
                                <x-input-error :messages="$errors->get('description')" class="mt-2" />
                            </div>

                            {{-- عنوان تدريسي --}}
                            <div class="mt-4">
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" name="is_teaching" value="1" {{ old('is_teaching') ? 'checked' : '' }}
                                        class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                                    <span class="text-sm font-medium text-gray-700">عنوان تدريسي (معلم...)</span>
                                </label>
                                <p class="mt-1 text-xs text-gray-500">
                                    العناوين التدريسية ما تخضع لقاعدة مطابقة الشهادة وسنوات الخدمة بحد الترفيع؛ القاعدة للعناوين الإدارية بس.
                                </p>
                            </div>
                        </div>
                    </div>

                    {{-- القسم الأيسر: المسميات الوظيفية --}}
                    <div class="bg-white overflow-hidden shadow-lg sm:rounded-lg">
                        <div class="bg-gradient-to-r from-green-600 to-emerald-600 px-6 py-4">
                            <div class="flex items-center justify-between">
                                <h3 class="text-lg font-bold text-white flex items-center">
                                    <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2">
                                        </path>
                                    </svg>
                                    المسميات الوظيفية
                                </h3>
                                <span class="text-sm text-green-100 font-semibold" id="titleCount">0 مسمى</span>
                            </div>
                        </div>

                        <div class="p-6 space-y-6">
                            {{-- منطقة إدخال المسميات --}}
                            <div>
                                <x-input-label for="job_titles" class="required flex items-center mb-2">
                                    <svg class="w-4 h-4 ml-1 text-green-600" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M4 6h16M4 10h16M4 14h16M4 18h16"></path>
                                    </svg>
                                    {{ __('قائمة المسميات الوظيفية') }}
                                    <span class="text-xs text-gray-500 font-normal mr-2">(كل مسمى في سطر جديد - من
                                        الأدنى للأعلى)</span>
                                </x-input-label>

                                <textarea id="job_titles" name="job_titles" rows="16" required
                                    class="block w-full border-gray-300 focus:border-green-500 focus:ring-green-500 rounded-md shadow-sm font-mono text-sm"
                                    placeholder="مسمى وظيفي 1&#10;مسمى وظيفي 2&#10;مسمى وظيفي 3&#10;...">{{ old('job_titles') }}</textarea>

                                <x-input-error :messages="$errors->get('job_titles')" class="mt-2" />

                                {{-- أمثلة سريعة --}}
                                <div class="mt-4 space-y-3">
                                    <div class="bg-blue-50 p-3 rounded-lg border border-blue-200">
                                        <p class="text-xs font-semibold text-blue-900 mb-2">💡 مثال للفئة القانونية:
                                        </p>
                                        <div
                                            class="bg-white p-2 rounded font-mono text-xs text-gray-700 leading-relaxed">
                                            معاون قانوني<br>
                                            قانوني<br>
                                            مشاور قانوني مساعد<br>
                                            مشاور قانوني<br>
                                            مشاور قانوني أقدم
                                        </div>
                                    </div>

                                    <div class="bg-green-50 p-3 rounded-lg border border-green-200">
                                        <p class="text-xs font-semibold text-green-900 mb-2">💡 مثال للفئة التدريسية:
                                        </p>
                                        <div
                                            class="bg-white p-2 rounded font-mono text-xs text-gray-700 leading-relaxed">
                                            مدرس رابع<br>
                                            مدرس ثالث<br>
                                            مدرس ثاني<br>
                                            مدرس أول<br>
                                            مدرس خبير
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- معاينة مباشرة --}}
                            <div id="preview" class="hidden">
                                <label
                                    class="block text-sm font-bold text-gray-700 mb-3 flex items-center border-b pb-2">
                                    <svg class="w-5 h-5 ml-1 text-green-600" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z">
                                        </path>
                                    </svg>
                                    معاينة التسلسل الوظيفي
                                </label>
                                <div id="previewList"
                                    class="bg-gradient-to-br from-green-50 to-emerald-50 p-4 rounded-lg border-2 border-green-200 max-h-96 overflow-y-auto shadow-inner">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- الأزرار --}}
                <div class="mt-8 bg-white overflow-hidden shadow-lg sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex items-center justify-between">
                            <a href="{{ route('hr.job-categories.index') }}"
                                class="inline-flex items-center px-6 py-3 bg-gray-300 border border-transparent rounded-md font-semibold text-sm text-gray-700 uppercase tracking-widest hover:bg-gray-400 transition shadow">
                                <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                                </svg>
                                {{ __('إلغاء') }}
                            </a>

                            <button type="submit"
                                class="inline-flex items-center px-8 py-3 bg-gradient-to-r from-blue-600 to-indigo-600 border border-transparent rounded-md font-semibold text-sm text-white uppercase tracking-widest hover:from-blue-700 hover:to-indigo-700 transition shadow-lg">
                                <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 4v16m8-8H4"></path>
                                </svg>
                                {{ __('حفظ الفئة والمسميات') }}
                            </button>
                        </div>
                    </div>
                </div>
            </form>

        </div>
    </div>

    <script>
        // عداد المسميات والمعاينة المباشرة المحسّنة
        const jobTitlesTextarea = document.getElementById('job_titles');
        const titleCount = document.getElementById('titleCount');
        const preview = document.getElementById('preview');
        const previewList = document.getElementById('previewList');

        jobTitlesTextarea.addEventListener('input', function() {
            const lines = this.value.split('\n').filter(line => line.trim() !== '');
            const count = lines.length;

            // تحديث العداد
            titleCount.textContent = count + ' مسمى';
            titleCount.classList.toggle('animate-pulse', count > 0);

            if (count > 0) {
                preview.classList.remove('hidden');

                let html = '<div class="space-y-3">';
                lines.forEach((line, index) => {
                    const isLast = index === lines.length - 1;
                    const isFirst = index === 0;

                    html += `
                        <div class="relative ${!isLast ? 'pb-8' : ''}">
                            <div class="flex items-center gap-3">
                                <!-- رقم المرحلة -->
                                <div class="flex-shrink-0 w-10 h-10 rounded-full bg-gradient-to-br ${
                                    isFirst ? 'from-green-600 to-emerald-600' : 
                                    isLast ? 'from-blue-600 to-indigo-600' : 
                                    'from-gray-600 to-gray-700'
                                } text-white flex items-center justify-center text-sm font-bold shadow-lg">
                                    ${index + 1}
                                </div>

                                <!-- البطاقة -->
                                <div class="flex-1 bg-white p-3 rounded-lg border-2 ${
                                    isFirst ? 'border-green-400 shadow-green-100' : 
                                    isLast ? 'border-blue-400 shadow-blue-100' : 
                                    'border-gray-300'
                                } shadow-md hover:shadow-lg transition-all">
                                    <div class="flex justify-between items-center">
                                        <span class="text-sm font-bold text-gray-800">${line.trim()}</span>
                                        ${isFirst ? '<span class="text-xs bg-green-100 text-green-800 px-2 py-1 rounded-full font-semibold">بداية المسار</span>' : ''}
                                        ${isLast ? '<span class="text-xs bg-blue-100 text-blue-800 px-2 py-1 rounded-full font-semibold">نهاية المسار</span>' : ''}
                                    </div>
                                </div>

                                <!-- السهم -->
                                ${!isLast ? `
                                                        <svg class="w-6 h-6 text-green-400 animate-pulse" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M15 19l-7-7 7-7"></path>
                                                        </svg>
                                                    ` : `
                                                        <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                                        </svg>
                                                    `}
                            </div>

                            <!-- الخط الرابط -->
                            ${!isLast ? '<div class="absolute right-5 top-12 w-0.5 h-8 bg-gradient-to-b from-green-300 to-green-200"></div>' : ''}
                        </div>
                    `;
                });

                // إضافة ملخص
                html += `
                        <div class="mt-6 p-4 bg-gradient-to-r from-blue-100 to-indigo-100 rounded-lg border-2 border-blue-300">
                            <div class="flex items-center justify-between text-sm">
                                <div class="flex items-center">
                                    <svg class="w-5 h-5 text-blue-600 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                    <span class="font-bold text-blue-900">إجمالي المسميات: ${count}</span>
                                </div>
                                <span class="text-blue-700">سيتم إنشاء ${count} قاعدة ترفيع تلقائياً</span>
                            </div>
                        </div>
                    `;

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

        // تحسين تجربة المستخدم - focus effects
        jobTitlesTextarea.addEventListener('focus', function() {
            this.parentElement.parentElement.classList.add('ring-2', 'ring-green-500', 'ring-opacity-50');
        });

        jobTitlesTextarea.addEventListener('blur', function() {
            this.parentElement.parentElement.classList.remove('ring-2', 'ring-green-500', 'ring-opacity-50');
        });
    </script>

    <style>
        .required::after {
            content: " *";
            color: #ef4444;
            font-weight: bold;
        }

        @keyframes pulse {

            0%,
            100% {
                opacity: 1;
            }

            50% {
                opacity: .5;
            }
        }

        .animate-pulse {
            animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
        }
    </style>
</x-app-layout>
