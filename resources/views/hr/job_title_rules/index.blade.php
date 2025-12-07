<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('قواعد المسميات الوظيفية') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @if (session('success'))
                <div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded">
                    {{ session('error') }}
                </div>
            @endif

            <!-- زر الإضافة -->
            <div class="mb-6 flex gap-4">
                <x-hr-dashboard-button />

                <a href="{{ route('hr.job-title-rules.create') }}"
                    class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 transition">
                    <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                    </svg>
                    {{ __('إضافة قاعدة جديدة') }}
                </a>
            </div>

            <!-- فلاتر -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <form method="GET" action="{{ route('hr.job-title-rules.index') }}" class="flex gap-4">
                        <div class="flex-1">
                            <x-input-label for="job_category" :value="__('الفئة الوظيفية')" />
                            <select id="job_category" name="job_category"
                                class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                <option value="">{{ __('الكل') }}</option>
                                <option value="قانوني" {{ request('job_category') == 'قانوني' ? 'selected' : '' }}>
                                    {{ __('قانوني') }}</option>
                                <option value="تدريسي" {{ request('job_category') == 'تدريسي' ? 'selected' : '' }}>
                                    {{ __('تدريسي') }}</option>
                                <option value="إداري" {{ request('job_category') == 'إداري' ? 'selected' : '' }}>
                                    {{ __('إداري') }}</option>
                                <option value="فني" {{ request('job_category') == 'فني' ? 'selected' : '' }}>
                                    {{ __('فني') }}</option>
                            </select>
                        </div>

                        <div class="flex-1">
                            <x-input-label for="job_grade_id" :value="__('الدرجة الوظيفية')" />
                            <select id="job_grade_id" name="job_grade_id"
                                class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                <option value="">{{ __('الكل') }}</option>
                                @for ($i = 1; $i <= 10; $i++)
                                    <option value="{{ $i }}"
                                        {{ request('job_grade_id') == $i ? 'selected' : '' }}>{{ __('الدرجة') }}
                                        {{ $i }}</option>
                                @endfor
                            </select>
                        </div>

                        <div class="flex-1">
                            <x-input-label for="is_active" :value="__('الحالة')" />
                            <select id="is_active" name="is_active"
                                class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                <option value="">{{ __('الكل') }}</option>
                                <option value="1" {{ request('is_active') == '1' ? 'selected' : '' }}>
                                    {{ __('نشط') }}</option>
                                <option value="0" {{ request('is_active') == '0' ? 'selected' : '' }}>
                                    {{ __('غير نشط') }}</option>
                            </select>
                        </div>

                        <div class="flex items-end">
                            <x-primary-button>
                                {{ __('بحث') }}
                            </x-primary-button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- الجدول -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    @if ($rules->count() > 0)
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th
                                            class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            #</th>
                                        <th
                                            class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            المسمى الوظيفي الحالي</th>
                                        <th
                                            class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            الدرجة</th>
                                        <th
                                            class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            المسمى التالي</th>
                                        <th
                                            class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            الفئة</th>
                                        <th
                                            class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            الحالة</th>
                                        <th
                                            class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                            الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach ($rules as $rule)
                                        <tr class="hover:bg-gray-50">
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                {{ $rule->id }}</td>
                                            <td class="px-6 py-4 text-sm text-gray-900">
                                                {{-- ✅ استخدام job_title بدلاً من title --}}
                                                {{ $rule->currentJobTitle->job_title ?? 'غير محدد' }}</td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                {{ $rule->job_grade_id }}</td>
                                            <td class="px-6 py-4 text-sm text-gray-900">
                                                {{-- ✅ استخدام job_title بدلاً من title --}}
                                                {{ $rule->nextJobTitle->job_title ?? 'لا يوجد (نهاية المسار)' }}
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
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
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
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
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                                <a href="{{ route('hr.job-title-rules.show', $rule->id) }}"
                                                    class="text-blue-600 hover:text-blue-900 ml-3">عرض</a>

                                                <a href="{{ route('hr.job-title-rules.edit', $rule->id) }}"
                                                    class="text-indigo-600 hover:text-indigo-900 ml-3">تعديل</a>

                                                <form method="POST"
                                                    action="{{ route('hr.job-title-rules.destroy', $rule->id) }}"
                                                    class="inline" onsubmit="return confirm('هل أنت متأكد من الحذف؟');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                        class="text-red-600 hover:text-red-900">حذف</button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-4">
                            {{ $rules->links() }}
                        </div>
                    @else
                        <div class="text-center py-8">
                            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2">
                                </path>
                            </svg>
                            <p class="mt-2 text-sm text-gray-500">لا توجد قواعد مسميات وظيفية</p>
                        </div>
                    @endif
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
