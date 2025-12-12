<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('تفاصيل كتاب الشكر') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            
            <div class="mb-4">
                <a href="{{ route('hr.appreciation-letters.index') }}" class="text-blue-600 hover:text-blue-900">
                    ← {{ __('العودة للقائمة') }}
                </a>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <h3 class="text-sm font-medium text-gray-500">{{ __('عنوان الكتاب') }}</h3>
                            <p class="mt-1 text-lg text-gray-900">{{ $letter->title }}</p>
                        </div>

                        <div>
                            <h3 class="text-sm font-medium text-gray-500">{{ __('الحالة') }}</h3>
                            <p class="mt-1">
                                @if($letter->status == 'draft')
                                    <span class="px-3 py-1 inline-flex text-sm leading-5 font-semibold rounded-full bg-gray-100 text-gray-800">
                                        <i class="fas fa-file ml-1"></i> مسودة
                                    </span>
                                @elseif($letter->status == 'pending')
                                    <span class="px-3 py-1 inline-flex text-sm leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">
                                        <i class="fas fa-clock ml-1"></i> معلق (في الصادرة)
                                    </span>
                                @else
                                    <span class="px-3 py-1 inline-flex text-sm leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                        <i class="fas fa-check-circle ml-1"></i> صادر
                                    </span>
                                @endif
                            </p>
                        </div>

                        @if($letter->status == 'issued')
                            <div>
                                <h3 class="text-sm font-medium text-gray-500">{{ __('رقم الكتاب') }}</h3>
                                <p class="mt-1 text-lg text-gray-900">{{ $letter->letter_number }}</p>
                            </div>

                            <div>
                                <h3 class="text-sm font-medium text-gray-500">{{ __('تاريخ الكتاب') }}</h3>
                                <p class="mt-1 text-lg text-gray-900">{{ $letter->letter_date?->format('Y-m-d') }}</p>
                            </div>
                        @endif

                        <div>
                            <h3 class="text-sm font-medium text-gray-500">{{ __('السنة') }}</h3>
                            <p class="mt-1 text-lg text-gray-900">{{ $letter->year }}</p>
                        </div>

                        <div>
                            <h3 class="text-sm font-medium text-gray-500">{{ __('النوع') }}</h3>
                            <p class="mt-1">
                                @if($letter->type == 'individual')
                                    <span class="px-3 py-1 inline-flex text-sm leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">
                                        فردي
                                    </span>
                                @else
                                    <span class="px-3 py-1 inline-flex text-sm leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                        جماعي
                                    </span>
                                @endif
                            </p>
                        </div>

                        <div>
                            <h3 class="text-sm font-medium text-gray-500">{{ __('التصنيف') }}</h3>
                            <p class="mt-1">
                                @if($letter->letter_category == 'regular')
                                    <span class="px-3 py-1 inline-flex text-sm leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">
                                        اعتيادي
                                    </span>
                                @else
                                    <span class="px-3 py-1 inline-flex text-sm leading-5 font-semibold rounded-full bg-purple-100 text-purple-800">
                                        رئيس الوزراء
                                    </span>
                                @endif
                            </p>
                        </div>

                        @if($letter->notes)
                        <div class="col-span-2">
                            <h3 class="text-sm font-medium text-gray-500">{{ __('ملاحظات') }}</h3>
                            <p class="mt-1 text-gray-900">{{ $letter->notes }}</p>
                        </div>
                        @endif
                    </div>

                    {{-- أزرار الإجراءات --}}
                    <div class="mt-6 border-t pt-6">
                        <div class="flex flex-wrap gap-3">
                            @if($letter->status == 'draft')
                                {{-- زر إرسال إلى الصادرة --}}
                                <a href="{{ route('hr.appreciation-letters.send-pending-form', $letter->id) }}"
                                    class="inline-flex items-center px-4 py-2 bg-yellow-500 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-yellow-600 active:bg-yellow-700 focus:outline-none focus:ring ring-yellow-300 transition">
                                    <i class="fas fa-paper-plane ml-2"></i>
                                    إرسال إلى الصادرة
                                </a>
                            @elseif($letter->status == 'pending')
                                {{-- زر إصدار الكتاب --}}
                                <a href="{{ route('hr.appreciation-letters.issue-form', $letter->id) }}"
                                    class="inline-flex items-center px-4 py-2 bg-green-500 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-green-600 active:bg-green-700 focus:outline-none focus:ring ring-green-300 transition">
                                    <i class="fas fa-check-circle ml-2"></i>
                                    إصدار الكتاب
                                </a>
                            @endif

                            {{-- زر الحذف (متاح لجميع الحالات) --}}
                            <form action="{{ route('hr.appreciation-letters.destroy', $letter->id) }}" method="POST" class="inline"
                                onsubmit="return confirm('هل أنت متأكد من حذف هذا الكتاب؟')">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                    class="inline-flex items-center px-4 py-2 bg-red-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-700 active:bg-red-800 focus:outline-none focus:ring ring-red-300 transition">
                                    <i class="fas fa-trash ml-2"></i>
                                    حذف
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            @if($letter->type == 'individual')
                <!-- الموظفون المستفيدون -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4">{{ __('الموظفون المستفيدون') }} ({{ $letter->employees->count() }})</h3>
                        
                        @if($letter->employees->count() > 0)
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">رقم الوظيفة</th>
                                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الاسم الكامل</th>
                                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">المسمى الوظيفي</th>
                                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الدرجة</th>
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white divide-y divide-gray-200">
                                        @foreach($letter->employees as $employee)
                                            <tr class="hover:bg-gray-50">
                                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $employee->job_number }}</td>
                                                <td class="px-6 py-4 text-sm text-gray-900">{{ $employee->full_name }}</td>
                                                <td class="px-6 py-4 text-sm text-gray-900">{{ $employee->get_job_title?->job_title }}</td>
                                                <td class="px-6 py-4 text-sm text-gray-900">{{ $employee->get_job_grade?->job_grade }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            @else
                <!-- المعايير -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold mb-4">{{ __('معايير الشمول') }}</h3>
                        
                        @if($letter->criteria->count() > 0)
                            <div class="space-y-3">
                                @foreach($letter->criteria as $criterion)
                                    <div class="flex items-center p-3 bg-gray-50 rounded-lg">
                                        <div class="flex-1">
                                            <span class="font-medium">
                                                @if($criterion->type == 'all')
                                                    {{ __('جميع الموظفين') }}
                                                @elseif($criterion->type == 'job_title')
                                                    {{ __('المسمى الوظيفي') }}: {{ $criterion->value }}
                                                @elseif($criterion->type == 'facility')
                                                    {{ __('المنشأة') }}: {{ $criterion->value }}
                                                @elseif($criterion->type == 'employment_type')
                                                    {{ __('نوع التوظيف') }}: {{ $criterion->value }}
                                                @elseif($criterion->type == 'job_grade')
                                                    {{ __('الدرجة الوظيفية') }}: {{ $criterion->value }}
                                                @elseif($criterion->type == 'gender')
                                                    {{ __('الجنس') }}: {{ $criterion->value }}
                                                @elseif($criterion->type == 'contract_type')
                                                    {{ __('نوع العقد') }}: {{ $criterion->value }}
                                                @endif
                                            </span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            @endif

        </div>
    </div>
</x-app-layout>
