<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            تفاصيل الفئة الوظيفية: {{ $category->category_name }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            {{-- بانر علوي --}}
            <div class="bg-gradient-to-r from-blue-50 to-green-50 border-l-4 border-blue-500 p-6 mb-6 rounded-lg shadow">
                <div class="flex justify-between items-center mb-3">
                    <div>
                        <h3 class="text-lg font-semibold mb-2 flex items-center">
                            <svg class="w-6 h-6 mr-2 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10">
                                </path>
                            </svg>
                            {{ $category->category_name }}
                        </h3>
                        <p class="text-sm text-gray-700">
                            @if ($category->description)
                                {{ $category->description }}
                            @else
                                عرض تفاصيل الفئة الوظيفية ومسار الترفيع والمسميات المرتبطة بها
                            @endif
                        </p>
                    </div>
                    <div class="flex gap-2">
                        <a href="{{ route('hr.job-categories.edit', $category->id) }}"
                           class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition">
                            تعديل
                        </a>
                        <x-hr-dashboard-button class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition" />
                        <a href="{{ route('hr.job-categories.index') }}"
                           class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700 transition">
                            رجوع
                        </a>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2 text-xs">
                    @if ($category->is_active)
                        <span class="px-3 py-1 rounded-full bg-green-100 text-green-800 font-semibold">نشط</span>
                    @else
                        <span class="px-3 py-1 rounded-full bg-red-100 text-red-800 font-semibold">غير نشط</span>
                    @endif
                    <span class="px-3 py-1 rounded-full bg-blue-100 text-blue-800 font-semibold">المسميات: {{ $category->jobTitles->count() }}</span>
                    @if ($category->category_name_en)
                        <span class="px-3 py-1 rounded-full bg-yellow-100 text-yellow-800 font-semibold" dir="ltr">{{ $category->category_name_en }}</span>
                    @endif
                </div>
            </div>

            {{-- إحصائيات الفئة --}}
            @php
                $stats = $category->getStatistics();
                $validation = $stats['validation'];
            @endphp

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <svg class="h-8 w-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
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
                                <svg class="h-8 w-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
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
                                <svg class="h-8 w-8 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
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
                <div class="bg-yellow-50 border-l-4 border-yellow-400 p-6 mb-6 rounded-lg shadow">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <svg class="h-6 w-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z">
                                </path>
                            </svg>
                        </div>
                        <div class="mr-3">
                            <h3 class="text-sm font-semibold text-yellow-800 mb-2">تنبيهات المسار الوظيفي</h3>
                            <div class="text-sm text-yellow-700">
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
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <div class="flex items-center justify-between mb-6 pb-4 border-b">
                        <h3 class="text-lg font-semibold text-gray-900">مسار الترفيع الوظيفي</h3>
                        <span class="px-3 py-1 rounded-full bg-blue-100 text-blue-800 text-sm font-semibold">
                            {{ count($category->promotion_path) }} مرحلة
                        </span>
                    </div>

                    @if (count($category->promotion_path) > 0)
                        <div class="space-y-4">
                            @foreach ($category->promotion_path as $index => $step)
                                <div class="relative">
                                    <div class="flex items-center gap-4">
                                        {{-- رقم المرحلة --}}
                                        <div class="flex-shrink-0 w-12 h-12 rounded-full bg-gradient-to-r from-blue-500 to-blue-600 text-white flex items-center justify-center text-lg font-bold shadow">
                                            {{ $index + 1 }}
                                        </div>

                                        {{-- معلومات المسمى --}}
                                        <div class="flex-1 bg-gradient-to-r from-blue-50 to-green-50 p-4 rounded-lg border-2 border-blue-200 hover:border-blue-400 transition">
                                            <div class="flex justify-between items-center">
                                                <div>
                                                    <h4 class="font-bold text-gray-900 text-lg">{{ $step['title'] }}</h4>
                                                    <p class="text-sm text-gray-600 mt-1">
                                                        <span class="font-semibold">الدرجة:</span>
                                                        <span class="px-2 py-1 bg-blue-600 text-white rounded-full text-xs mr-1">{{ $step['grade'] }}</span>
                                                    </p>
                                                </div>

                                                {{-- عرض القواعد المرتبطة --}}
                                                @php
                                                    $rulesCount = $category->jobTitleRules()->where('job_title_id', $step['id'])->count();
                                                @endphp
                                                @if ($rulesCount > 0)
                                                    <div class="text-center">
                                                        <span class="px-3 py-1 bg-green-100 text-green-800 rounded-full text-xs font-semibold">
                                                            {{ $rulesCount }} قاعدة
                                                        </span>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>

                                        {{-- السهم للمرحلة التالية --}}
                                        @if ($step['next_id'])
                                            <div class="flex-shrink-0">
                                                <svg class="w-8 h-8 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M15 19l-7-7 7-7"></path>
                                                </svg>
                                            </div>
                                        @else
                                            <div class="flex-shrink-0">
                                                <div class="px-4 py-2 bg-green-100 text-green-800 rounded-full text-xs font-bold">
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
                            <svg class="mx-auto h-16 w-16 text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                                </path>
                            </svg>
                            <h3 class="text-lg font-semibold text-gray-700 mb-2">لا توجد مسميات وظيفية</h3>
                            <p class="text-gray-500">لم يتم إضافة أي مسميات لهذه الفئة بعد</p>
                        </div>
                    @endif
                </div>
            </div>

            {{-- جدول المسميات والقواعد المفصل --}}
            @if ($category->jobTitles->count() > 0)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold text-gray-900 mb-6 pb-4 border-b">جميع المسميات والقواعد</h3>

                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">المسمى الوظيفي</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">الدرجة</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">المسمى التالي</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">القواعد</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach ($jobTitlesWithPath as $item)
                                        @php
                                            $jobTitle = $item['job_title'];
                                            $rules = $item['rules'];
                                        @endphp
                                        <tr class="hover:bg-gray-50 transition">
                                            <td class="px-6 py-4 text-sm font-medium text-gray-900">
                                                {{ $jobTitle->job_title }}
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="px-3 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">
                                                    {{ $jobTitle->job_grade_id ?? 'N/A' }}
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 text-sm text-gray-900">
                                                @if ($jobTitle->next_job_title_id)
                                                    @php
                                                        $nextTitle = $category->jobTitles->firstWhere('id', $jobTitle->next_job_title_id);
                                                    @endphp
                                                    {{ $nextTitle->job_title ?? 'غير معروف' }}
                                                @else
                                                    <span class="text-green-600 font-semibold">نهاية المسار</span>
                                                @endif
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="px-3 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">
                                                    {{ $rules->count() }} قاعدة
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                                @if ($rules->count() > 0)
                                                    <a href="{{ route('hr.job-title-rules.show', $rules->first()->id) }}"
                                                       class="px-3 py-1 text-sm bg-blue-100 text-blue-700 rounded hover:bg-blue-200 transition">
                                                        عرض القواعد
                                                    </a>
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
                    <h3 class="text-lg font-semibold text-gray-900 mb-4 pb-4 border-b">إجراءات سريعة</h3>
                    <div class="flex flex-wrap gap-3">
                        <a href="{{ route('hr.job-categories.edit', $category->id) }}"
                           class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700 transition">
                            تعديل معلومات الفئة
                        </a>

                        <a href="{{ route('hr.job-title-rules.create') }}"
                           class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700 transition">
                            إضافة قاعدة جديدة
                        </a>

                        <form method="POST" action="{{ route('hr.job-categories.destroy', $category->id) }}" class="inline"
                            onsubmit="return confirm('هل أنت متأكد من حذف هذه الفئة؟ سيتم حذف جميع المسميات والقواعد المرتبطة بها!');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700 transition">
                                حذف الفئة
                            </button>
                        </form>
                    </div>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
