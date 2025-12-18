<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            حالة التسريع للموظف
        </h2>
    </x-slot>

    <div class="py-12" dir="rtl">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            {{-- العنوان + زر العودة --}}
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-2xl font-bold text-gray-800">
                    <i class="fas fa-tachometer-alt ml-2 text-blue-600"></i>
                    حالة التسريع
                </h2>

                <a href="{{ url()->previous() }}"
                    class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white tracking-widest hover:bg-gray-700 active:bg-gray-800 focus:outline-none focus:ring ring-gray-300 transition">
                    <i class="fas fa-arrow-right ml-2"></i>
                    العودة
                </a>
            </div>

            {{-- البانر التوضيحي --}}
            <div class="bg-gradient-to-r from-blue-50 to-indigo-50 border-l-4 border-blue-500 p-6 mb-6 rounded-lg shadow">
                <h3 class="text-lg font-semibold mb-2 flex items-center">
                    <svg class="w-6 h-6 ml-2 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    التسريع وفق قرار (103)
                </h3>
                <p class="text-sm text-gray-700">
                    يوضح هذا القسم حالة التسريع للموظف وفقاً للقرار (103)، بما في ذلك الشروط المطلوبة والترقيات المستحقة.
                </p>
            </div>

            {{-- معلومات الموظف --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="px-6 py-4 border-b bg-indigo-800">
                    <h5 class="font-semibold text-white">معلومات الموظف</h5>
                </div>
                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                        <div>
                            <span class="text-gray-600">الاسم الكامل:</span>
                            <span class="font-semibold mr-2">{{ $employee->full_name }}</span>
                        </div>
                        <div>
                            <span class="text-gray-600">رقم الموظف:</span>
                            <span class="font-semibold mr-2">{{ $employee->job_number }}</span>
                        </div>
                        <div>
                            <span class="text-gray-600">العنوان الوظيفي:</span>
                            <span class="font-semibold mr-2">{{ $employee->jobTitle?->job_title ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="text-gray-600">الدرجة الوظيفية:</span>
                            <span class="font-semibold mr-2">{{ $employee->jobGrade?->job_grade ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="text-gray-600">المرحلة:</span>
                            <span class="font-semibold mr-2">{{ $employee->careerStage?->career_stage ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="text-gray-600">الراتب الحالي:</span>
                            <span class="font-semibold mr-2">{{ number_format($employee->nominal_salary ?? 0, 0) }} دينار</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- حالة التسريع --}}
            @if(isset($accelerationStatus) && $accelerationStatus)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="px-6 py-4 border-b bg-blue-800">
                        <h5 class="font-semibold text-white">حالة التسريع</h5>
                    </div>
                    <div class="p-6">

                        {{-- الأهلية للتسريع --}}
                        <div class="mb-6">
                            <h6 class="text-md font-semibold mb-3">
                                @if(isset($accelerationStatus['eligible']) && $accelerationStatus['eligible'])
                                    <span class="text-green-600"><i class="fas fa-check-circle ml-1"></i> الموظف مؤهل للتسريع</span>
                                @else
                                    <span class="text-red-600"><i class="fas fa-times-circle ml-1"></i> الموظف غير مؤهل للتسريع</span>
                                @endif
                            </h6>

                            @if(isset($accelerationStatus['reason']))
                                <p class="text-sm text-gray-700 mb-3">
                                    <strong>السبب:</strong> {{ $accelerationStatus['reason'] }}
                                </p>
                            @endif
                        </div>

                        {{-- تفاصيل التسريع --}}
                        @if(isset($accelerationStatus['acceleration_type']))
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                                <div class="p-4 bg-gray-50 rounded">
                                    <span class="text-gray-600 text-sm">نوع التسريع:</span>
                                    <span class="font-semibold mr-2">
                                        @if($accelerationStatus['acceleration_type'] === 'same_category')
                                            ترقية داخل نفس الفئة
                                        @elseif($accelerationStatus['acceleration_type'] === 'different_category')
                                            ترقية إلى فئة أعلى
                                        @else
                                            {{ $accelerationStatus['acceleration_type'] }}
                                        @endif
                                    </span>
                                </div>

                                @if(isset($accelerationStatus['target_job_grade']))
                                    <div class="p-4 bg-gray-50 rounded">
                                        <span class="text-gray-600 text-sm">الدرجة المستهدفة:</span>
                                        <span class="font-semibold mr-2 text-green-700">{{ $accelerationStatus['target_job_grade'] }}</span>
                                    </div>
                                @endif

                                @if(isset($accelerationStatus['target_career_stage']))
                                    <div class="p-4 bg-gray-50 rounded">
                                        <span class="text-gray-600 text-sm">المرحلة المستهدفة:</span>
                                        <span class="font-semibold mr-2 text-green-700">{{ $accelerationStatus['target_career_stage'] }}</span>
                                    </div>
                                @endif

                                @if(isset($accelerationStatus['promotion_date']))
                                    <div class="p-4 bg-gray-50 rounded">
                                        <span class="text-gray-600 text-sm">تاريخ الترقية المتوقع:</span>
                                        <span class="font-semibold mr-2">{{ $accelerationStatus['promotion_date'] }}</span>
                                    </div>
                                @endif
                            </div>
                        @endif

                        {{-- الشروط المطلوبة --}}
                        @if(isset($accelerationStatus['requirements']) && is_array($accelerationStatus['requirements']))
                            <div class="mb-6">
                                <h6 class="text-md font-semibold mb-3">الشروط المطلوبة:</h6>
                                <div class="space-y-2">
                                    @foreach($accelerationStatus['requirements'] as $requirement)
                                        <div class="flex items-start p-3 bg-gray-50 rounded">
                                            @if(isset($requirement['met']) && $requirement['met'])
                                                <i class="fas fa-check-circle text-green-500 ml-2 mt-1"></i>
                                            @else
                                                <i class="fas fa-times-circle text-red-500 ml-2 mt-1"></i>
                                            @endif
                                            <div class="flex-grow">
                                                <p class="text-sm font-medium">{{ $requirement['name'] ?? '' }}</p>
                                                @if(isset($requirement['description']))
                                                    <p class="text-xs text-gray-600">{{ $requirement['description'] }}</p>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        {{-- الترقيات المستحقة --}}
                        @if(isset($accelerationStatus['pending_promotions']) && count($accelerationStatus['pending_promotions']) > 0)
                            <div class="mb-6">
                                <h6 class="text-md font-semibold mb-3">الترقيات المستحقة:</h6>
                                <div class="overflow-x-auto">
                                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                                        <thead class="bg-gray-50">
                                            <tr>
                                                <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">النوع</th>
                                                <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">التاريخ</th>
                                                <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">الحالة</th>
                                                <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">الإجراءات</th>
                                            </tr>
                                        </thead>
                                        <tbody class="bg-white divide-y divide-gray-200">
                                            @foreach($accelerationStatus['pending_promotions'] as $promotion)
                                                <tr>
                                                    <td class="px-4 py-2">{{ $promotion['type'] ?? '-' }}</td>
                                                    <td class="px-4 py-2">{{ $promotion['date'] ?? '-' }}</td>
                                                    <td class="px-4 py-2">
                                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold
                                                            {{ ($promotion['status'] ?? '') === 'pending' ? 'bg-yellow-100 text-yellow-800' : 'bg-green-100 text-green-800' }}">
                                                            {{ $promotion['status_label'] ?? $promotion['status'] ?? '-' }}
                                                        </span>
                                                    </td>
                                                    <td class="px-4 py-2">
                                                        @if(isset($promotion['id']) && isset($promotion['can_execute']) && $promotion['can_execute'])
                                                            <form method="POST" action="{{ route('hr.academic-placement.execute-acceleration', $promotion['id']) }}" class="inline">
                                                                @csrf
                                                                <button type="submit" class="text-blue-600 hover:text-blue-900 text-xs">
                                                                    تنفيذ الترقية
                                                                </button>
                                                            </form>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endif

                    </div>
                </div>
            @else
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <div class="flex items-center justify-center p-8 text-gray-500">
                            <div class="text-center">
                                <i class="fas fa-info-circle text-4xl mb-3"></i>
                                <p>لا توجد معلومات تسريع متاحة لهذا الموظف</p>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

        </div>
    </div>
</x-app-layout>
