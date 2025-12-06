<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('تفاصيل الفئة الوظيفية: ') }}{{ $category->category_name }}
            </h2>
            <div class="flex gap-2">
                <a href="{{ route('hr.job-categories.edit', $category->id) }}"
                    class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 transition">
                    <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z">
                        </path>
                    </svg>
                    {{ __('تعديل الفئة') }}
                </a>
                <a href="{{ route('hr.job-categories.index') }}"
                    class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 transition">
                    <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                    </svg>
                    {{ __('رجوع') }}
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            {{-- معلومات الفئة الأساسية --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="flex items-center justify-between mb-6 pb-4 border-b">
                        <h3 class="text-lg font-semibold text-gray-900">المعلومات الأساسية</h3>
                        @if ($category->is_active)
                            <span
                                class="px-3 py-1 bg-green-100 text-green-800 text-xs font-semibold rounded-full">نشط</span>
                        @else
                            <span class="px-3 py-1 bg-red-100 text-red-800 text-xs font-semibold rounded-full">غير
                                نشط</span>
                        @endif
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">اسم الفئة</label>
                            <p class="text-lg font-semibold text-gray-900">{{ $category->category_name }}</p>
                        </div>

                        @if ($category->category_name_en)
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">الاسم بالإنجليزية</label>
                                <p class="text-lg text-gray-900">{{ $category->category_name_en }}</p>
                            </div>
                        @endif

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">عدد المسميات</label>
                            <p class="text-lg font-semibold text-blue-600">{{ $category->jobTitles->count() }}</p>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">ترتيب العرض</label>
                            <p class="text-lg text-gray-900">{{ $category->sort_order }}</p>
                        </div>

                        @if ($category->description)
                            <div class="md:col-span-2 lg:col-span-4">
                                <label class="block text-sm font-medium text-gray-700 mb-1">الوصف</label>
                                <p class="text-gray-700 bg-gray-50 p-3 rounded-lg">{{ $category->description }}</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- إحصائيات الفئة --}}
            @php
                $stats = $category->getStatistics();
                $validation = $stats['validation'];
            @endphp

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <svg class="h-8 w-8 text-blue-600" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                                    </path>
                                </svg>
                            </div>
                            <div class="mr-4">
                                <p class="text-sm font-medium text-gray-500">إجمالي المسميات</p>
                                <p class="text-2xl font-bold text-gray-900">{{ $stats['total_titles'] }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <svg class="h-8 w-8 text-green-600" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                            </div>
                            <div class="mr-4">
                                <p class="text-sm font-medium text-gray-500">طول المسار</p>
                                <p class="text-2xl font-bold text-gray-900">{{ $stats['path_length'] }} مرحلة</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <svg class="h-8 w-8 text-purple-600" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                                </svg>
                            </div>
                            <div class="mr-4">
                                <p class="text-sm font-medium text-gray-500">نطاق الدرجات</p>
                                <p class="text-2xl font-bold text-gray-900">
                                    {{ $stats['grade_range']['max'] ?? 'N/A' }} -
                                    {{ $stats['grade_range']['min'] ?? 'N/A' }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- التحقق من صحة المسار --}}
            @if (!$validation['complete'])
                <div class="bg-yellow-50 border-l-4 border-yellow-400 p-6 rounded-lg">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <svg class="h-6 w-6 text-yellow-400" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z">
                                </path>
                            </svg>
                        </div>
                        <div class="mr-3">
                            <h3 class="text-sm font-medium text-yellow-800">تنبيهات المسار الوظيفي</h3>
                            <div class="mt-2 text-sm text-yellow-700">
                                <ul class="list-disc list-inside space-y-1">
                                    @foreach ($validation['issues'] as $issue)
                                        <li>{{ $issue }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            {{-- مسار الترفيع المرئي --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="flex items-center justify-between mb-6 pb-4 border-b">
                        <h3 class="text-lg font-semibold text-gray-900">مسار الترفيع الوظيفي</h3>
                        <span class="text-sm text-gray-500">{{ count($category->promotion_path) }} مرحلة</span>
                    </div>

                    @if (count($category->promotion_path) > 0)
                        <div class="space-y-4">
                            @foreach ($category->promotion_path as $index => $step)
                                <div class="relative">
                                    <div class="flex items-center gap-4">
                                        {{-- رقم المرحلة --}}
                                        <div
                                            class="flex-shrink-0 w-12 h-12 rounded-full bg-gradient-to-br from-blue-600 to-indigo-600 text-white flex items-center justify-center text-lg font-bold shadow-lg">
                                            {{ $index + 1 }}
                                        </div>

                                        {{-- معلومات المسمى --}}
                                        <div
                                            class="flex-1 bg-gradient-to-r from-blue-50 to-indigo-50 p-4 rounded-lg border-2 border-blue-200 hover:border-blue-400 transition-all">
                                            <div class="flex justify-between items-center">
                                                <div>
                                                    <h4 class="font-bold text-gray-900 text-lg">
                                                        {{ $step['title'] }}</h4>
                                                    <p class="text-sm text-gray-600 mt-1">
                                                        <span class="font-semibold">الدرجة:</span>
                                                        <span
                                                            class="px-2 py-1 bg-blue-600 text-white rounded-full text-xs ml-1">{{ $step['grade'] }}</span>
                                                    </p>
                                                </div>

                                                {{-- عرض القواعد المرتبطة --}}
                                                @php
                                                    $rulesCount = $category
                                                        ->jobTitleRules()
                                                        ->where('job_title_id', $step['id'])
                                                        ->count();
                                                @endphp
                                                @if ($rulesCount > 0)
                                                    <div class="text-center">
                                                        <span
                                                            class="px-3 py-1 bg-green-100 text-green-800 rounded-full text-xs font-semibold">
                                                            {{ $rulesCount }} قاعدة
                                                        </span>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>

                                        {{-- السهم للمرحلة التالية --}}
                                        @if ($step['next_id'])
                                            <div class="flex-shrink-0">
                                                <svg class="w-8 h-8 text-blue-400" fill="none"
                                                    stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        stroke-width="3" d="M15 19l-7-7 7-7"></path>
                                                </svg>
                                            </div>
                                        @else
                                            <div class="flex-shrink-0">
                                                <div
                                                    class="px-4 py-2 bg-green-100 text-green-800 rounded-full text-xs font-bold">
                                                    نهاية المسار
                                                </div>
                                            </div>
                                        @endif
                                    </div>

                                    {{-- الخط الرابط بين المراحل --}}
                                    @if ($step['next_id'] && $index < count($category->promotion_path) - 1)
                                        <div class="absolute right-6 top-16 w-0.5 h-8 bg-blue-300"></div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center py-12">
                            <svg class="mx-auto h-16 w-16 text-gray-400" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                                </path>
                            </svg>
                            <h3 class="mt-4 text-lg font-medium text-gray-900">لا توجد مسميات وظيفية</h3>
                            <p class="mt-2 text-sm text-gray-500">لم يتم إضافة أي مسميات لهذه الفئة بعد</p>
                        </div>
                    @endif
                </div>
            </div>

            {{-- جدول المسميات والقواعد المفصل --}}
            @if ($category->jobTitles->count() > 0)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-6 pb-4 border-b">جميع المسميات والقواعد
                        </h3>

                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th
                                            class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            المسمى الوظيفي</th>
                                        <th
                                            class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            الدرجة</th>
                                        <th
                                            class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            المسمى التالي</th>
                                        <th
                                            class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            القواعد</th>
                                        <th
                                            class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach ($jobTitlesWithPath as $item)
                                        @php
                                            $jobTitle = $item['job_title'];
                                            $rules = $item['rules'];
                                        @endphp
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-6 py-4 text-sm font-medium text-gray-900">
                                                {{ $jobTitle->job_title }}
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span
                                                    class="px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">
                                                    {{ $jobTitle->job_grade_id ?? 'N/A' }}
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 text-sm text-gray-900">
                                                @if ($jobTitle->next_job_title_id)
                                                    @php
                                                        $nextTitle = $category->jobTitles->firstWhere(
                                                            'id',
                                                            $jobTitle->next_job_title_id,
                                                        );
                                                    @endphp
                                                    {{ $nextTitle->job_title ?? 'غير معروف' }}
                                                @else
                                                    <span class="text-green-600 font-semibold">نهاية المسار</span>
                                                @endif
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span
                                                    class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">
                                                    {{ $rules->count() }} قاعدة
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                                @if ($rules->count() > 0)
                                                    <a href="{{ route('hr.job-title-rules.show', $rules->first()->id) }}"
                                                        class="text-blue-600 hover:text-blue-900">عرض القواعد</a>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif

            {{-- أزرار الإجراءات السريعة --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900 mb-4">إجراءات سريعة</h3>
                    <div class="flex flex-wrap gap-3">
                        <a href="{{ route('hr.job-categories.edit', $category->id) }}"
                            class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 transition">
                            <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z">
                                </path>
                            </svg>
                            تعديل معلومات الفئة
                        </a>

                        <a href="{{ route('hr.job-title-rules.create') }}"
                            class="inline-flex items-center px-4 py-2 bg-green-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-green-700 transition">
                            <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 4v16m8-8H4"></path>
                            </svg>
                            إضافة قاعدة جديدة
                        </a>

                        <form method="POST" action="{{ route('hr.job-categories.destroy', $category->id) }}"
                            class="inline"
                            onsubmit="return confirm('هل أنت متأكد من حذف هذه الفئة؟ سيتم حذف جميع المسميات والقواعد المرتبطة بها!');">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                class="inline-flex items-center px-4 py-2 bg-red-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-700 transition">
                                <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16">
                                    </path>
                                </svg>
                                حذف الفئة
                            </button>
                        </form>
                    </div>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
