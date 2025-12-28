<x-app-layout>

    {{-- العنوان + أزرار --}}
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800">{{ $employee->full_name }}</h2>

            <div class="flex gap-2">
                <a href="{{ route('hr.employee-details.print', $employee->id) }}"
                    class="px-4 py-2 bg-gray-600 text-white rounded hover:bg-gray-700">طباعة</a>

                <a href="{{ route('hr.employee-details.index') }}"
                    class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">عودة للبحث</a>
            </div>
        </div>
    </x-slot>

    <div class="py-10" dir="rtl">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            {{-- Banner المحسّن --}}
            <div class="bg-gradient-to-r from-blue-600 to-green-600 text-white p-6 rounded-lg shadow-lg">
                <div class="flex items-center justify-between mb-3">
                    <div>
                        <h3 class="text-2xl font-bold mb-1">{{ $employee->full_name }} <span class="text-lg font-normal opacity-90">- {{ $employee->facility?->name ?? $employee->get_facility?->facility_name ?? 'غير محدد' }}</span></h3>
                        <p class="text-sm opacity-90">
                            {{ $employee->get_job_title?->job_title }} • {{ $employee->get_facility?->facility_name }}
                        </p>
                    </div>
                    <div class="text-left">
                        <div class="text-3xl font-bold">{{ $employee->job_number }}</div>
                        <div class="text-xs opacity-75">الرقم الوظيفي</div>
                    </div>
                </div>
                <div class="flex gap-4 text-sm">
                    <div class="flex items-center gap-1">
                        <span class="opacity-75">الدرجة:</span>
                        <span class="font-semibold">{{ $employee->get_job_grade?->job_grade }}</span>
                    </div>
                    <div class="flex items-center gap-1">
                        <span class="opacity-75">المرحلة:</span>
                        <span class="font-semibold">{{ $employee->get_career_stage?->career_stage }}</span>
                    </div>
                    <div class="flex items-center gap-1">
                        <span class="opacity-75">الشهادة:</span>
                        <span class="font-semibold">{{ $employee->get_academic_achievement?->academic_achievement ?? 'غير محدد' }}</span>
                    </div>
                    <div class="flex items-center gap-1">
                        <span class="opacity-75">الراتب الاسمي:</span>
                        <span class="font-semibold">{{ number_format($employee->nominal_salary ?? 0) }} دينار</span>
                    </div>
                </div>

                {{-- كتب الشكر المتاحة --}}
                @php
                    $sortedAppreciationLetters = collect($appreciationLetters)->sortBy('letter_date')->values();
                @endphp
                @if($sortedAppreciationLetters->count() > 0)
                    <div class="mt-4 pt-4 border-t border-white/20">
                        <div class="flex items-center gap-2 mb-2">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                            </svg>
                            <span class="font-semibold">كتب الشكر المتاحة: {{ $sortedAppreciationLetters->count() }}</span>
                        </div>
                        <div class="flex flex-col gap-1 text-sm max-h-32 overflow-y-auto">
                            @foreach($sortedAppreciationLetters as $index => $letter)
                                <div class="flex items-center gap-2 bg-white/10 rounded px-2 py-1">
                                    <span class="bg-white/20 rounded-full w-5 h-5 flex items-center justify-center text-xs font-bold">{{ $index + 1 }}</span>
                                    <span class="opacity-75">رقم:</span>
                                    <span class="font-semibold">{{ $letter['letter_number'] ?? '-' }}</span>
                                    <span class="opacity-75">|</span>
                                    <span class="opacity-90">{{ $letter['title'] }}</span>
                                    <span class="opacity-75">-</span>
                                    <span class="font-semibold">{{ \Carbon\Carbon::parse($letter['letter_date'])->format('Y-m-d') }}</span>
                                    <span class="text-xs opacity-60">({{ $letter['category'] }})</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @else
                    <div class="mt-4 pt-4 border-t border-white/20">
                        <div class="flex items-center gap-2 text-sm opacity-75">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                            </svg>
                            <span>لا توجد كتب شكر متاحة</span>
                        </div>
                    </div>
                @endif
            </div>

            {{-- لوحة التحكم الشاملة - Dashboard --}}
            <div class="bg-white shadow-lg rounded-lg p-6">
                <h3 class="text-xl font-bold text-gray-800 mb-4 flex items-center gap-2">
                    <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                    </svg>
                    لوحة المتابعة الشاملة
                </h3>

                {{-- التحذيرات والبيانات الناقصة --}}
                @php
                    $hasAllowanceMissingData = isset($allowanceDetails['has_missing_data']) && $allowanceDetails['has_missing_data'];
                    $hasPromotionMissingData = isset($promotionDetails['has_missing_data']) && $promotionDetails['has_missing_data'];
                    $hasActivePenalties = $penaltyStats['active_penalties'] > 0;
                @endphp

                {{-- ✅ تنبيه التسريع النشط --}}
                @if($hasActiveAcceleration && $accelerationInfo)
                    <div class="mb-6 p-4 bg-blue-50 border-r-4 border-blue-500 rounded-lg">
                        <h4 class="font-bold text-blue-800 mb-2 flex items-center gap-2">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-11a1 1 0 10-2 0v2H7a1 1 0 100 2h2v2a1 1 0 102 0v-2h2a1 1 0 100-2h-2V7z" clip-rule="evenodd"></path>
                            </svg>
                            موظف مشمول بآلية التسريع (القرار 103)
                        </h4>
                        <div class="space-y-2 text-sm text-blue-900">
                            <p class="font-medium">
                                🎓 هذا الموظف يخضع حالياً لآلية التسريع لاحتساب الشهادة الأولية، ولا يستحق علاوات أو ترفيعات عادية حتى ينتهي التسريع.
                            </p>
                            <div class="mt-3 p-3 bg-white rounded border border-blue-200">
                                <div class="grid grid-cols-2 gap-3 text-xs">
                                    <div>
                                        <span class="text-gray-600">الخطوة التالية:</span>
                                        <span class="font-semibold">{{ $accelerationInfo['next_step'] }}</span>
                                    </div>
                                    <div>
                                        <span class="text-gray-600">تاريخ الاستحقاق:</span>
                                        <span class="font-semibold">{{ \Carbon\Carbon::parse($accelerationInfo['eligibility_date'])->format('Y-m-d') }}</span>
                                    </div>
                                    <div>
                                        <span class="text-gray-600">من الدرجة:</span>
                                        <span class="font-semibold">{{ $accelerationInfo['from_grade'] }}</span>
                                    </div>
                                    <div>
                                        <span class="text-gray-600">إلى الدرجة:</span>
                                        <span class="font-semibold">{{ $accelerationInfo['to_grade'] }}</span>
                                    </div>
                                    <div>
                                        <span class="text-gray-600">الدورة التدريبية:</span>
                                        <span class="font-semibold {{ $accelerationInfo['training_completed'] ? 'text-green-600' : 'text-red-600' }}">
                                            {{ $accelerationInfo['training_completed'] ? '✓ مكتملة' : '✗ لم تكتمل بعد' }}
                                        </span>
                                    </div>
                                    <div>
                                        <span class="text-gray-600">الحالة:</span>
                                        <span class="font-semibold {{ $accelerationInfo['status'] === 'eligible' ? 'text-green-600' : 'text-orange-600' }}">
                                            {{ $accelerationInfo['status'] === 'eligible' ? 'مستحق' : 'قيد الانتظار' }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif

                @if($hasAllowanceMissingData || $hasPromotionMissingData || $hasActivePenalties)
                    <div class="mb-6 p-4 bg-yellow-50 border-r-4 border-yellow-400 rounded-lg">
                        <h4 class="font-bold text-yellow-800 mb-2 flex items-center gap-2">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                            </svg>
                            تنبيهات مهمة
                        </h4>
                        <div class="space-y-2 text-sm">
                            @if($hasAllowanceMissingData)
                                <div class="flex items-start gap-2">
                                    <span class="text-red-600 font-bold">•</span>
                                    <span class="text-yellow-800">
                                        <strong>العلاوة:</strong> بيانات ناقصة ({{ implode(', ', $allowanceDetails['missing_data']) }})
                                    </span>
                                </div>
                            @endif
                            @if($hasPromotionMissingData)
                                <div class="flex items-start gap-2">
                                    <span class="text-red-600 font-bold">•</span>
                                    <span class="text-yellow-800">
                                        <strong>الترفيع:</strong> بيانات ناقصة ({{ implode(', ', $promotionDetails['missing_data']) }})
                                    </span>
                                </div>
                            @endif
                            @if($hasActivePenalties)
                                <div class="flex items-start gap-2">
                                    <span class="text-red-600 font-bold">•</span>
                                    <span class="text-yellow-800">
                                        <strong>عقوبات نافذة:</strong> {{ $penaltyStats['active_penalties'] }} عقوبة ({{ $penaltyStats['total_delay_months'] }} شهر تأخير)
                                    </span>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif

                {{-- حالة الاستحقاق --}}
                <div class="grid grid-cols-1 md:grid-cols-{{ $hasActiveAcceleration ? '3' : '2' }} gap-6 mb-6">

                    {{-- بطاقة العلاوة --}}
                    <div class="relative overflow-hidden rounded-lg border-2
                        @if($hasActiveAcceleration)
                            border-gray-300 bg-gray-100 opacity-60
                        @elseif($hasAllowanceMissingData)
                            border-red-300 bg-red-50
                        @elseif($allowanceEligibility)
                            border-green-300 bg-green-50
                        @else
                            border-gray-300 bg-gray-50
                        @endif
                        p-5">

                        <div class="flex items-center justify-between mb-3">
                            <h4 class="text-lg font-bold text-gray-800">العلاوة السنوية</h4>
                            @if($hasActiveAcceleration)
                                <span class="px-3 py-1 rounded-full text-xs font-bold bg-blue-600 text-white">
                                    مُعلّق (تسريع)
                                </span>
                            @elseif($hasAllowanceMissingData)
                                <span class="px-3 py-1 rounded-full text-xs font-bold bg-red-600 text-white">
                                    بيانات ناقصة
                                </span>
                            @elseif($allowanceEligibility)
                                <span class="px-3 py-1 rounded-full text-xs font-bold bg-green-600 text-white">
                                    ✓ مستحق
                                </span>
                            @else
                                <span class="px-3 py-1 rounded-full text-xs font-bold bg-gray-600 text-white">
                                    غير مستحق
                                </span>
                            @endif
                        </div>

                        @if($hasActiveAcceleration)
                            <div class="text-sm text-gray-700">
                                العلاوات العادية معلّقة بسبب وجود تسريع نشط
                            </div>
                        @elseif(isset($allowanceDetails['requires_promotion']) && $allowanceDetails['requires_promotion'])
                            <div class="text-sm text-blue-700 p-3 bg-blue-50 rounded">
                                <strong>⚠️ {{ $allowanceDetails['message'] }}</strong>
                                <p class="text-xs mt-1">الرجاء مراجعة قسم الترفيع لمعرفة موعد الاستحقاق</p>
                            </div>
                        @elseif(isset($allowanceDetails['reached_maximum']) && $allowanceDetails['reached_maximum'])
                            <div class="text-sm text-gray-700 p-3 bg-gray-50 rounded">
                                <strong>🏆 {{ $allowanceDetails['message'] }}</strong>
                            </div>
                        @elseif(isset($allowanceDetails['no_allowance_available']) && $allowanceDetails['no_allowance_available'])
                            <div class="text-sm text-gray-700 p-3 bg-gray-50 rounded">
                                {{ $allowanceDetails['message'] }}
                            </div>
                        @elseif(!$hasAllowanceMissingData && isset($allowanceDetails['next_allowance_date']) && $allowanceDetails['next_allowance_date'] !== null)
                            <div class="space-y-3">
                                <div class="flex justify-between items-end">
                                    <div>
                                        <div class="text-xs text-gray-600 mb-1">تاريخ الاستحقاق</div>
                                        <div class="text-xl font-bold text-gray-800">
                                            {{ $allowanceDetails['next_allowance_date'] }}
                                        </div>
                                    </div>
                                    <div class="text-left">
                                        <div class="text-xs text-gray-600 mb-1">الأشهر المتبقية</div>
                                        <div class="text-3xl font-bold
                                            @if(isset($allowanceDetails['months_remaining']) && $allowanceDetails['months_remaining'] <= 0)
                                                text-green-600
                                            @else
                                                text-blue-600
                                            @endif">
                                            {{ $allowanceDetails['months_remaining'] ?? '–' }}
                                        </div>
                                    </div>
                                </div>

                                {{-- Progress Bar --}}
                                @if(isset($allowanceDetails['base_months']) && isset($allowanceDetails['months_remaining']))
                                    @php
                                        $totalMonths = $allowanceDetails['base_months'] - $allowanceDetails['advancement_months'] + $allowanceDetails['delay_months'];
                                        $elapsedMonths = max(0, $totalMonths - $allowanceDetails['months_remaining']);
                                        $progressPercent = $totalMonths > 0 ? min(100, ($elapsedMonths / $totalMonths) * 100) : 0;
                                    @endphp
                                    <div class="mt-3">
                                        <div class="flex justify-between text-xs text-gray-600 mb-1">
                                            <span>التقدم</span>
                                            <span>{{ number_format($progressPercent, 0) }}%</span>
                                        </div>
                                        <div class="w-full bg-gray-200 rounded-full h-3 overflow-hidden">
                                            <div class="h-full rounded-full transition-all duration-500
                                                @if($progressPercent >= 100)
                                                    bg-green-500
                                                @elseif($progressPercent >= 75)
                                                    bg-blue-500
                                                @else
                                                    bg-blue-400
                                                @endif"
                                                style="width: {{ $progressPercent }}%">
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @else
                            <div class="text-sm text-red-700">
                                يرجى إكمال البيانات الناقصة لحساب الاستحقاق
                            </div>
                        @endif
                    </div>

                    {{-- بطاقة الترفيع --}}
                    <div class="relative overflow-hidden rounded-lg border-2
                        @if($hasActiveAcceleration)
                            border-gray-300 bg-gray-100 opacity-60
                        @elseif($employee->job_grade_id <= 1)
                            border-blue-300 bg-blue-50
                        @elseif($hasPromotionMissingData)
                            border-red-300 bg-red-50
                        @elseif($promotionEligibility)
                            border-green-300 bg-green-50
                        @else
                            border-gray-300 bg-gray-50
                        @endif
                        p-5">

                        <div class="flex items-center justify-between mb-3">
                            <h4 class="text-lg font-bold text-gray-800">الترفيع الوظيفي</h4>
                            @if($hasActiveAcceleration)
                                <span class="px-3 py-1 rounded-full text-xs font-bold bg-blue-600 text-white">
                                    مُعلّق (تسريع)
                                </span>
                            @elseif($employee->job_grade_id <= 1)
                                <span class="px-3 py-1 rounded-full text-xs font-bold bg-blue-600 text-white">
                                    أعلى درجة
                                </span>
                            @elseif($hasPromotionMissingData)
                                <span class="px-3 py-1 rounded-full text-xs font-bold bg-red-600 text-white">
                                    بيانات ناقصة
                                </span>
                            @elseif($promotionEligibility)
                                <span class="px-3 py-1 rounded-full text-xs font-bold bg-green-600 text-white">
                                    ✓ مستحق
                                </span>
                            @else
                                <span class="px-3 py-1 rounded-full text-xs font-bold bg-gray-600 text-white">
                                    غير مستحق
                                </span>
                            @endif
                        </div>

                        @if($hasActiveAcceleration)
                            <div class="text-sm text-gray-700">
                                الترفيعات العادية معلّقة بسبب وجود تسريع نشط
                            </div>
                        @elseif($employee->job_grade_id <= 1)
                            <div class="text-sm text-blue-700">
                                الموظف في الدرجة الأولى (أعلى درجة وظيفية)
                            </div>
                        @elseif(!$hasPromotionMissingData)
                            <div class="space-y-3">
                                <div class="flex justify-between items-end">
                                    <div>
                                        <div class="text-xs text-gray-600 mb-1">تاريخ الاستحقاق</div>
                                        <div class="text-xl font-bold text-gray-800">
                                            {{ $promotionDetails['next_promotion_date'] ?? 'غير محدد' }}
                                        </div>
                                    </div>
                                    <div class="text-left">
                                        <div class="text-xs text-gray-600 mb-1">الأشهر المتبقية</div>
                                        <div class="text-3xl font-bold
                                            @if(isset($promotionDetails['months_remaining']) && $promotionDetails['months_remaining'] <= 0)
                                                text-green-600
                                            @else
                                                text-blue-600
                                            @endif">
                                            {{ $promotionDetails['months_remaining'] ?? '–' }}
                                        </div>
                                    </div>
                                </div>

                                {{-- Progress Bar --}}
                                @if(isset($promotionDetails['required_base_months']) && isset($promotionDetails['months_remaining']))
                                    @php
                                        $totalMonths = $promotionDetails['required_base_months']
                                            - $promotionDetails['appreciation_credit_months']
                                            + $promotionDetails['penalty_delay_months'];
                                        $elapsedMonths = max(0, $totalMonths - $promotionDetails['months_remaining']);
                                        $progressPercent = $totalMonths > 0 ? min(100, ($elapsedMonths / $totalMonths) * 100) : 0;
                                    @endphp
                                    <div class="mt-3">
                                        <div class="flex justify-between text-xs text-gray-600 mb-1">
                                            <span>التقدم</span>
                                            <span>{{ number_format($progressPercent, 0) }}%</span>
                                        </div>
                                        <div class="w-full bg-gray-200 rounded-full h-3 overflow-hidden">
                                            <div class="h-full rounded-full transition-all duration-500
                                                @if($progressPercent >= 100)
                                                    bg-green-500
                                                @elseif($progressPercent >= 75)
                                                    bg-blue-500
                                                @else
                                                    bg-blue-400
                                                @endif"
                                                style="width: {{ $progressPercent }}%">
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                {{-- ✅ حالة الدورة التدريبية --}}
                                @if(isset($promotionDetails['has_training_requirement']))
                                    <div class="mt-3 p-2 rounded-lg border text-xs
                                        @if($promotionDetails['training_status'] === 'exempt')
                                            bg-purple-100 border-purple-300
                                        @elseif($promotionDetails['has_training_requirement'])
                                            bg-green-100 border-green-300
                                        @else
                                            bg-red-100 border-red-300
                                        @endif">
                                        <div class="flex items-center justify-between">
                                            <span class="font-medium text-gray-700">
                                                <i class="fas fa-graduation-cap ml-1"></i>
                                                الدورة التدريبية
                                            </span>
                                            <span class="font-semibold
                                                @if($promotionDetails['training_status'] === 'exempt')
                                                    text-purple-700
                                                @elseif($promotionDetails['has_training_requirement'])
                                                    text-green-700
                                                @else
                                                    text-red-700
                                                @endif">
                                                @if($promotionDetails['training_status'] === 'exempt')
                                                    <i class="fas fa-star ml-1"></i> معفى
                                                @elseif($promotionDetails['has_training_requirement'])
                                                    <i class="fas fa-check-circle ml-1"></i> مكتملة
                                                @else
                                                    <i class="fas fa-times-circle ml-1"></i> ناقصة
                                                @endif
                                            </span>
                                        </div>
                                        @if($promotionDetails['training_status'] === 'completed' && isset($promotionDetails['training_course_code']))
                                            <div class="mt-1 pt-1 border-t border-green-200 text-green-700">
                                                <span><i class="fas fa-hashtag ml-1"></i> {{ $promotionDetails['training_course_code'] }}</span>
                                                <span class="mr-2"><i class="fas fa-calendar-check ml-1"></i> {{ \Carbon\Carbon::parse($promotionDetails['training_completion_date'])->format('Y-m-d') }}</span>
                                            </div>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @else
                            <div class="text-sm text-red-700">
                                يرجى إكمال البيانات الناقصة لحساب الاستحقاق
                            </div>
                        @endif
                    </div>

                    {{-- ✅ بطاقة التسريع --}}
                    @if($hasActiveAcceleration && $accelerationInfo)
                        <div class="relative overflow-hidden rounded-lg border-2 border-purple-300 bg-purple-50 p-5">
                            <div class="flex items-center justify-between mb-3">
                                <h4 class="text-lg font-bold text-gray-800">التسريع (القرار 103)</h4>
                                <span class="px-3 py-1 rounded-full text-xs font-bold
                                    {{ $accelerationInfo['status'] === 'eligible' ? 'bg-green-600' : 'bg-orange-600' }} text-white">
                                    {{ $accelerationInfo['status'] === 'eligible' ? '✓ مستحق' : 'قيد الانتظار' }}
                                </span>
                            </div>

                            <div class="space-y-3">
                                <div class="flex justify-between items-end">
                                    <div>
                                        <div class="text-xs text-gray-600 mb-1">تاريخ الاستحقاق</div>
                                        <div class="text-xl font-bold text-gray-800">
                                            {{ \Carbon\Carbon::parse($accelerationInfo['eligibility_date'])->format('Y-m-d') }}
                                        </div>
                                    </div>
                                    <div class="text-left">
                                        <div class="text-xs text-gray-600 mb-1">الخطوة التالية</div>
                                        <div class="text-3xl font-bold text-purple-600">
                                            {{ $accelerationInfo['next_step'] }}
                                        </div>
                                    </div>
                                </div>

                                {{-- معلومات التسريع --}}
                                <div class="mt-3 p-3 bg-white rounded-lg border border-purple-200">
                                    <div class="grid grid-cols-2 gap-3 text-xs">
                                        <div>
                                            <span class="text-gray-600">من الدرجة:</span>
                                            <span class="font-semibold">{{ $accelerationInfo['from_grade'] }}</span>
                                        </div>
                                        <div>
                                            <span class="text-gray-600">إلى الدرجة:</span>
                                            <span class="font-semibold">{{ $accelerationInfo['to_grade'] }}</span>
                                        </div>
                                        <div class="col-span-2">
                                            <span class="text-gray-600">الدورة التدريبية:</span>
                                            <span class="font-semibold {{ $accelerationInfo['training_completed'] ? 'text-green-600' : 'text-red-600' }}">
                                                {{ $accelerationInfo['training_completed'] ? '✓ مكتملة' : '✗ لم تكتمل بعد' }}
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                {{-- عدد الخطوات المتبقية --}}
                                @if(isset($accelerationSteps) && $accelerationSteps['has_acceleration'])
                                    <div class="mt-2 text-xs text-gray-600">
                                        <span class="font-semibold">إجمالي الخطوات:</span>
                                        {{ $accelerationSteps['total_steps'] }}
                                        <span class="mx-1">•</span>
                                        <span class="text-green-600">✓ {{ $accelerationSteps['completed_steps'] }} مكتملة</span>
                                        <span class="mx-1">•</span>
                                        <span class="text-orange-600">⏳ {{ $accelerationSteps['pending_steps'] }} متبقية</span>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>

                {{-- معلومات إضافية سريعة --}}
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div class="text-center p-4 bg-yellow-50 rounded-lg border border-yellow-200">
                        <div class="text-2xl font-bold text-yellow-700">{{ $appreciationStats['total_months'] }}</div>
                        <div class="text-xs text-gray-600 mt-1">أشهر قدم متاحة</div>
                        <div class="text-xs text-gray-500">({{ $appreciationStats['total_count'] }} كتاب شكر)</div>
                    </div>

                    <div class="text-center p-4 bg-red-50 rounded-lg border border-red-200">
                        <div class="text-2xl font-bold text-red-700">{{ $penaltyStats['total_delay_months'] }}</div>
                        <div class="text-xs text-gray-600 mt-1">أشهر تأخير</div>
                        <div class="text-xs text-gray-500">({{ $penaltyStats['active_penalties'] }} عقوبة نافذة)</div>
                    </div>

                    <div class="text-center p-4 bg-blue-50 rounded-lg border border-blue-200">
                        <div class="text-2xl font-bold text-blue-700">{{ $leaveStats['total_leaves'] }}</div>
                        <div class="text-xs text-gray-600 mt-1">إجمالي الإجازات</div>
                        <div class="text-xs text-gray-500">{{ $leaveStats['annual_leaves'] }} سنوية • {{ $leaveStats['sick_leaves'] }} مرضية</div>
                    </div>

                    <div class="text-center p-4 bg-green-50 rounded-lg border border-green-200">
                        <div class="text-2xl font-bold text-green-700">
                            {{ $allowanceHistory->count() + $promotionHistory->count() }}
                        </div>
                        <div class="text-xs text-gray-600 mt-1">سجل الحركات</div>
                        <div class="text-xs text-gray-500">{{ $allowanceHistory->count() }} علاوة • {{ $promotionHistory->count() }} ترفيع</div>
                    </div>
                </div>
            </div>

            {{-- الخط الزمني للأحداث المهمة --}}
            <div class="bg-white shadow-lg rounded-lg p-6">
                <h3 class="text-xl font-bold text-gray-800 mb-6 flex items-center gap-2">
                    <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    الخط الزمني (من الأحدث إلى الأقدم)
                </h3>

                <div class="relative">
                    {{-- الخط الرأسي --}}
                    <div class="absolute right-4 top-0 bottom-0 w-0.5 bg-gradient-to-b from-blue-300 via-purple-300 to-green-300"></div>

                    <div class="space-y-6">
                        @php
                            // جمع جميع الأحداث التاريخية (المكتملة فقط)
                            $allHistoricalEvents = collect();

                            // تحديد أولويات الأحداث (للترتيب عند التساوي في التاريخ)
                            $eventPriority = [
                                'acceleration' => 1, // التسريع أولاً
                                'promotion' => 2,    // ثم الترفيع
                                'allowance' => 3,    // ثم العلاوة
                            ];

                            // إضافة العلاوات
                            foreach ($allowanceHistory as $allowance) {
                                $allHistoricalEvents->push([
                                    'type' => 'allowance',
                                    'date' => $allowance->allowance_date,
                                    'priority' => $eventPriority['allowance'],
                                    'sub_priority' => 0, // لا يوجد ترتيب فرعي
                                    'data' => $allowance,
                                ]);
                            }

                            // إضافة الترفيعات
                            foreach ($promotionHistory as $promotion) {
                                $allHistoricalEvents->push([
                                    'type' => 'promotion',
                                    'date' => $promotion->promotion_date,
                                    'priority' => $eventPriority['promotion'],
                                    'sub_priority' => 0, // لا يوجد ترتيب فرعي
                                    'data' => $promotion,
                                ]);
                            }

                            // إضافة التسريعات (المنفذة والقادمة)
                            if (isset($accelerationSteps) && $accelerationSteps['has_acceleration']) {
                                foreach ($accelerationSteps['accelerations'] as $acceleration) {
                                    $allHistoricalEvents->push([
                                        'type' => 'acceleration',
                                        'date' => $acceleration->eligibility_date,
                                        'priority' => $eventPriority['acceleration'],
                                        'sub_priority' => $acceleration->acceleration_step,
                                        'status' => $acceleration->status, // لتمييز المنفذة من القادمة
                                        'data' => $acceleration,
                                    ]);
                                }
                            }

                            // إضافة العلاوة القادمة
                            if (!$hasActiveAcceleration && !$hasAllowanceMissingData &&
                                isset($allowanceDetails['next_allowance_date']) &&
                                $allowanceDetails['next_allowance_date'] !== null &&
                                !isset($allowanceDetails['requires_promotion'])) {
                                $allHistoricalEvents->push([
                                    'type' => 'allowance_upcoming',
                                    'date' => $allowanceDetails['next_allowance_date'],
                                    'priority' => $eventPriority['allowance'],
                                    'sub_priority' => 0,
                                    'status' => $allowanceEligibility ? 'eligible' : 'pending',
                                    'data' => $allowanceDetails,
                                ]);
                            }

                            // إضافة الترفيع القادم
                            if (!$hasActiveAcceleration && $employee->job_grade_id > 1 &&
                                !$hasPromotionMissingData &&
                                isset($promotionDetails['next_promotion_date'])) {
                                $allHistoricalEvents->push([
                                    'type' => 'promotion_upcoming',
                                    'date' => $promotionDetails['next_promotion_date'],
                                    'priority' => $eventPriority['promotion'],
                                    'sub_priority' => 0,
                                    'status' => $promotionEligibility ? 'eligible' : 'pending',
                                    'data' => $promotionDetails,
                                ]);
                            }

                            // ترتيب جميع الأحداث حسب التاريخ من الأحدث إلى الأقدم
                            // ثم حسب الأولوية عند التساوي في التاريخ
                            // ثم حسب الترتيب الفرعي (مثل رقم خطوة التسريع)
                            $sortedEvents = $allHistoricalEvents->sortBy([
                                ['date', 'desc'],         // ترتيب حسب التاريخ تنازلياً
                                ['priority', 'asc'],      // ثم حسب الأولوية تصاعدياً (1,2,3)
                                ['sub_priority', 'asc'],  // ثم حسب الترتيب الفرعي (رقم الخطوة)
                            ])->values();
                        @endphp

                        {{-- عرض جميع الأحداث المرتبة (التاريخية والقادمة) --}}
                        @foreach($sortedEvents as $event)
                            @if($event['type'] === 'allowance')
                                {{-- علاوة --}}
                                <div class="relative pr-12">
                                    <div class="absolute right-2.5 w-3 h-3 bg-blue-500 rounded-full border-2 border-white shadow"></div>
                                    <div class="bg-blue-50 rounded-lg p-4 border-r-4 border-blue-500">
                                        <div class="flex justify-between items-start mb-1">
                                            <h4 class="font-bold text-blue-700">علاوة سنوية</h4>
                                            <span class="text-xs text-gray-500">
                                                {{ \Carbon\Carbon::parse($event['data']->allowance_date)->format('Y-m-d') }}
                                            </span>
                                        </div>
                                        <p class="text-sm text-gray-700">
                                            من المرحلة {{ $event['data']->from_career_stage }} إلى {{ $event['data']->to_career_stage }}
                                        </p>
                                        <p class="text-xs text-gray-600 mt-1">
                                            الراتب: {{ number_format($event['data']->old_salary) }} ← {{ number_format($event['data']->new_salary) }} دينار
                                        </p>
                                    </div>
                                </div>
                            @elseif($event['type'] === 'promotion')
                                {{-- ترفيع --}}
                                <div class="relative pr-12">
                                    <div class="absolute right-2.5 w-3 h-3 bg-green-500 rounded-full border-2 border-white shadow"></div>
                                    <div class="bg-green-50 rounded-lg p-4 border-r-4 border-green-500">
                                        <div class="flex justify-between items-start mb-1">
                                            <h4 class="font-bold text-green-700">ترفيع وظيفي</h4>
                                            <span class="text-xs text-gray-500">
                                                {{ \Carbon\Carbon::parse($event['data']->promotion_date)->format('Y-m-d') }}
                                            </span>
                                        </div>
                                        <p class="text-sm text-gray-700">
                                            من الدرجة {{ $event['data']->from_job_grade }} إلى الدرجة {{ $event['data']->to_job_grade }}
                                        </p>
                                        <p class="text-xs text-gray-600 mt-1">
                                            الراتب: {{ number_format($event['data']->old_salary) }} ← {{ number_format($event['data']->new_salary) }} دينار
                                        </p>
                                    </div>
                                </div>
                            @elseif($event['type'] === 'acceleration')
                                {{-- تسريع (منفذ أو قادم) --}}
                                @php
                                    $statusColor = match($event['status']) {
                                        'executed' => 'purple',
                                        'eligible' => 'green',
                                        'pending' => 'orange',
                                        'cancelled' => 'gray',
                                        default => 'gray'
                                    };
                                    $statusText = match($event['status']) {
                                        'executed' => 'تم التنفيذ',
                                        'eligible' => 'مستحق',
                                        'pending' => 'قيد الانتظار',
                                        'cancelled' => 'ملغي',
                                        default => 'غير معروف'
                                    };
                                    $isExecuted = $event['status'] === 'executed';
                                @endphp
                                <div class="relative pr-12">
                                    <div class="absolute right-2.5 w-3 h-3 bg-{{ $statusColor }}-{{ $isExecuted ? '500' : '400' }} rounded-full border-2 border-white shadow
                                        {{ $event['status'] === 'eligible' ? 'animate-pulse' : '' }}"></div>
                                    <div class="bg-{{ $statusColor }}-50 rounded-lg p-4 border-r-4 border-{{ $statusColor }}-{{ $isExecuted ? '500' : '400' }}">
                                        <div class="flex justify-between items-start mb-1">
                                            <h4 class="font-bold text-{{ $statusColor }}-700">
                                                ⚡ تسريع - الخطوة {{ $event['data']->acceleration_step }}
                                                <span class="text-xs bg-{{ $statusColor }}-600 text-white px-2 py-0.5 rounded-full mr-2">
                                                    {{ $statusText }}
                                                </span>
                                            </h4>
                                            <span class="text-xs text-gray-500">
                                                {{ \Carbon\Carbon::parse($event['data']->eligibility_date)->format('Y-m-d') }}
                                            </span>
                                        </div>
                                        <p class="text-sm text-gray-700">
                                            من الدرجة {{ $event['data']->from_job_grade }} إلى الدرجة {{ $event['data']->to_job_grade }}
                                        </p>
                                        <p class="text-xs text-gray-600 mt-1">
                                            الدورة التدريبية:
                                            <span class="{{ $event['data']->training_course_completed ? 'text-green-600' : 'text-red-600' }}">
                                                {{ $event['data']->training_course_completed ? '✓ مكتملة' : '✗ غير مكتملة' }}
                                            </span>
                                        </p>
                                        @if($isExecuted && $event['data']->execution_date)
                                            <p class="text-xs text-gray-500 mt-1">
                                                تاريخ التنفيذ: {{ \Carbon\Carbon::parse($event['data']->execution_date)->format('Y-m-d') }}
                                            </p>
                                        @endif
                                    </div>
                                </div>
                            @elseif($event['type'] === 'allowance_upcoming')
                                {{-- علاوة قادمة --}}
                                @php
                                    $isEligible = $event['status'] === 'eligible';
                                @endphp
                                <div class="relative pr-12">
                                    <div class="absolute right-2.5 w-3 h-3 bg-{{ $isEligible ? 'green' : 'gray' }}-400 rounded-full border-2 border-white shadow
                                        {{ $isEligible ? 'animate-pulse' : '' }}"></div>
                                    <div class="bg-gradient-to-l from-{{ $isEligible ? 'green' : 'gray' }}-50 to-transparent rounded-lg p-4 border-r-4 border-{{ $isEligible ? 'green' : 'gray' }}-400">
                                        <div class="flex justify-between items-start mb-1">
                                            <h4 class="font-bold text-{{ $isEligible ? 'green' : 'gray' }}-700">
                                                العلاوة القادمة
                                                @if($isEligible)
                                                    <span class="text-xs bg-green-600 text-white px-2 py-0.5 rounded-full mr-2">مستحق الآن</span>
                                                @endif
                                            </h4>
                                            <span class="text-xs text-gray-500">
                                                {{ $event['data']['next_allowance_date'] }}
                                            </span>
                                        </div>
                                        <p class="text-sm text-{{ $isEligible ? 'green' : 'gray' }}-700">
                                            @if($isEligible)
                                                الموظف مستحق للعلاوة الآن
                                            @else
                                                متبقي {{ $event['data']['months_remaining'] }} شهر
                                            @endif
                                        </p>
                                    </div>
                                </div>
                            @elseif($event['type'] === 'promotion_upcoming')
                                {{-- ترفيع قادم --}}
                                @php
                                    $isEligible = $event['status'] === 'eligible';
                                @endphp
                                <div class="relative pr-12">
                                    <div class="absolute right-2.5 w-3 h-3 bg-{{ $isEligible ? 'purple' : 'gray' }}-400 rounded-full border-2 border-white shadow
                                        {{ $isEligible ? 'animate-pulse' : '' }}"></div>
                                    <div class="bg-gradient-to-l from-{{ $isEligible ? 'purple' : 'gray' }}-50 to-transparent rounded-lg p-4 border-r-4 border-{{ $isEligible ? 'purple' : 'gray' }}-400">
                                        <div class="flex justify-between items-start mb-1">
                                            <h4 class="font-bold text-{{ $isEligible ? 'purple' : 'gray' }}-700">
                                                الترفيع القادم
                                                @if($isEligible)
                                                    <span class="text-xs bg-purple-600 text-white px-2 py-0.5 rounded-full mr-2">مستحق الآن</span>
                                                @endif
                                            </h4>
                                            <span class="text-xs text-gray-500">
                                                {{ $event['data']['next_promotion_date'] }}
                                            </span>
                                        </div>
                                        <p class="text-sm text-{{ $isEligible ? 'purple' : 'gray' }}-700">
                                            @if($isEligible)
                                                الموظف مستحق للترفيع الآن
                                            @else
                                                متبقي {{ $event['data']['months_remaining'] }} شهر
                                            @endif
                                        </p>
                                    </div>
                                </div>
                            @endif
                        @endforeach

                        {{-- رسالة إذا لم يكن هناك أحداث --}}
                        @if($sortedEvents->isEmpty() && (!isset($accelerationSteps) || !$accelerationSteps['has_acceleration']))
                            <div class="text-center py-8 text-gray-500">
                                <p>لا توجد أحداث في الخط الزمني</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>


            {{-- الاستحقاق --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                {{-- العلاوة --}}
                <div class="bg-white shadow rounded-lg p-6">
                    <div class="flex justify-between mb-4">
                        <h3 class="font-semibold">استحقاق العلاوة</h3>
                        @if(isset($allowanceDetails['has_missing_data']) && $allowanceDetails['has_missing_data'])
                            <span class="px-3 py-1 rounded text-sm bg-red-100 text-red-700">
                                بيانات ناقصة
                            </span>
                        @else
                            <span
                                class="px-3 py-1 rounded text-sm
                                {{ $allowanceEligibility ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' }}">
                                {{ $allowanceEligibility ? 'مستحق' : 'غير مستحق' }}
                            </span>
                        @endif
                    </div>

                    @if(isset($allowanceDetails['has_missing_data']) && $allowanceDetails['has_missing_data'])
                        {{-- عرض رسالة النقص في البيانات --}}
                        <div class="p-4 bg-red-50 border-r-4 border-red-400 rounded-lg">
                            <p class="text-red-800 font-medium mb-2">
                                ⚠️ لا يمكن حساب استحقاق العلاوة بسبب نقص في البيانات التالية:
                            </p>
                            <ul class="list-disc list-inside text-red-700 text-sm space-y-1">
                                @foreach($allowanceDetails['missing_data'] as $missing)
                                    <li>{{ $missing }}</li>
                                @endforeach
                            </ul>
                            <p class="mt-3 text-red-600 text-xs">
                                الرجاء إكمال البيانات الناقصة لإجراء الحساب بشكل دقيق وصحيح.
                            </p>
                        </div>
                    @elseif(isset($allowanceDetails['requires_promotion']) && $allowanceDetails['requires_promotion'])
                        {{-- الموظف يحتاج للترفيع --}}
                        <div class="p-4 bg-blue-50 border-r-4 border-blue-400 rounded-lg">
                            <p class="text-blue-800 font-medium mb-2">
                                ⚠️ {{ $allowanceDetails['message'] }}
                            </p>
                            <p class="text-blue-700 text-sm">
                                الرجاء مراجعة قسم الترفيع لمعرفة موعد الاستحقاق.
                            </p>
                        </div>
                    @elseif(isset($allowanceDetails['reached_maximum']) && $allowanceDetails['reached_maximum'])
                        {{-- وصل للحد الأقصى --}}
                        <div class="p-4 bg-gray-50 border-r-4 border-gray-400 rounded-lg">
                            <p class="text-gray-800 font-medium">
                                🏆 {{ $allowanceDetails['message'] }}
                            </p>
                        </div>
                    @elseif(isset($allowanceDetails['no_allowance_available']) && $allowanceDetails['no_allowance_available'])
                        {{-- لا توجد علاوة متاحة --}}
                        <div class="p-4 bg-gray-50 border-r-4 border-gray-400 rounded-lg">
                            <p class="text-gray-700">
                                {{ $allowanceDetails['message'] }}
                            </p>
                        </div>
                    @elseif(isset($allowanceDetails['next_allowance_date']) && $allowanceDetails['next_allowance_date'] !== null)
                        {{-- عرض البيانات العادية --}}
                        <div class="text-sm space-y-2">
                            <p><span class="text-gray-600">تاريخ الاستحقاق:</span>
                                <span class="font-semibold">{{ $allowanceDetails['next_allowance_date'] }}</span>
                            </p>

                            <p><span class="text-gray-600">الأشهر المتبقية:</span>
                                <span class="font-semibold">{{ $allowanceDetails['months_remaining'] ?? 'غير محدد' }}</span>
                            </p>

                            {{-- تفاصيل الحساب --}}
                            <details class="mt-3">
                                <summary class="cursor-pointer text-blue-600 hover:text-blue-800 font-medium">
                                    📊 تفاصيل الحساب
                                </summary>
                                <div class="mt-3 p-3 bg-gray-50 rounded text-xs space-y-1">
                                    <p><strong>تاريخ البداية:</strong> {{ $allowanceDetails['start_date'] }}
                                        <span class="text-gray-500">({{ $allowanceDetails['start_date_source'] }})</span>
                                    </p>
                                    <p><strong>الأشهر الأساسية:</strong> {{ $allowanceDetails['base_months'] }} شهر</p>
                                    <p><strong>القدم (كتب الشكر):</strong>
                                        <span class="text-green-600 font-bold">-{{ $allowanceDetails['advancement_months'] }}</span> شهر
                                    </p>
                                    <p><strong>التأخير (عقوبات):</strong>
                                        <span class="text-red-600 font-bold">+{{ $allowanceDetails['delay_months'] }}</span> شهر
                                    </p>
                                    <hr class="my-2">
                                    <p class="font-bold">المعادلة: {{ $allowanceDetails['calculation_formula'] }}</p>
                                    @if($allowanceDetails['leave_excluded_months'] > 0)
                                        <p class="text-orange-600">
                                            <strong>⚠️ إجازات مؤثرة:</strong> +{{ $allowanceDetails['leave_excluded_months'] }} شهر
                                        </p>
                                    @endif
                                </div>
                            </details>
                        </div>
                    @else
                        {{-- حالة غير متوقعة --}}
                        <div class="text-sm text-gray-700">
                            لا توجد معلومات متاحة حالياً
                        </div>
                    @endif
                </div>

                {{-- الترفيع --}}
                <div class="bg-white shadow rounded-lg p-6">
                    <div class="flex justify-between mb-4">
                        <h3 class="font-semibold">استحقاق الترفيع</h3>
                        @if($employee->job_grade_id <= 1)
                            <span class="px-3 py-1 rounded text-sm bg-blue-100 text-blue-700">
                                في أعلى درجة
                            </span>
                        @elseif(isset($promotionDetails['has_missing_data']) && $promotionDetails['has_missing_data'])
                            <span class="px-3 py-1 rounded text-sm bg-red-100 text-red-700">
                                بيانات ناقصة
                            </span>
                        @else
                            <span
                                class="px-3 py-1 rounded text-sm
                                {{ $promotionEligibility ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' }}">
                                {{ $promotionEligibility ? 'مستحق' : 'غير مستحق' }}
                            </span>
                        @endif
                    </div>

                    @if($employee->job_grade_id <= 1)
                        {{-- الموظف في الدرجة الأولى - لا يمكن الترفيع --}}
                        <div class="text-sm p-4 bg-blue-50 rounded-lg border border-blue-200">
                            <p class="text-blue-800 font-medium mb-2">
                                🏆 الموظف في الدرجة الأولى (أعلى درجة وظيفية)
                            </p>
                            <p class="text-blue-700 text-xs">
                                لا يمكن الترفيع إلى درجة أعلى. يمكن الحصول على علاوات سنوية فقط.
                            </p>
                        </div>
                    @elseif(isset($promotionDetails['has_missing_data']) && $promotionDetails['has_missing_data'])
                        {{-- عرض رسالة النقص في البيانات --}}
                        <div class="p-4 bg-red-50 border-r-4 border-red-400 rounded-lg">
                            <p class="text-red-800 font-medium mb-2">
                                ⚠️ لا يمكن حساب استحقاق الترفيع بسبب نقص في البيانات التالية:
                            </p>
                            <ul class="list-disc list-inside text-red-700 text-sm space-y-1">
                                @foreach($promotionDetails['missing_data'] as $missing)
                                    <li>{{ $missing }}</li>
                                @endforeach
                            </ul>
                            <p class="mt-3 text-red-600 text-xs">
                                الرجاء إكمال البيانات الناقصة لإجراء الحساب بشكل دقيق وصحيح.
                            </p>
                        </div>
                    @else
                        {{-- الموظف يمكن ترفيعه --}}
                        <div class="text-sm space-y-2">
                            <p><span class="text-gray-600">تاريخ الاستحقاق:</span>
                                <span class="font-semibold">{{ $promotionDetails['next_promotion_date'] ?? 'غير محدد' }}</span>
                            </p>

                            <p><span class="text-gray-600">الأشهر المتبقية:</span>
                                <span class="font-semibold">{{ $promotionDetails['months_remaining'] ?? 'غير محدد' }}</span>
                            </p>

                            {{-- ✅ حالة الدورة التدريبية --}}
                            @if(isset($promotionDetails['has_training_requirement']))
                                <div class="mt-3 p-3 rounded-lg border
                                    @if($promotionDetails['training_status'] === 'exempt')
                                        bg-purple-50 border-purple-300
                                    @elseif($promotionDetails['has_training_requirement'])
                                        bg-green-50 border-green-300
                                    @else
                                        bg-red-50 border-red-300
                                    @endif">
                                    <div class="flex items-center justify-between">
                                        <span class="text-gray-700 font-medium">الدورة التدريبية:</span>
                                        <span class="px-2 py-1 rounded-full text-xs font-semibold
                                            @if($promotionDetails['training_status'] === 'exempt')
                                                bg-purple-600 text-white
                                            @elseif($promotionDetails['has_training_requirement'])
                                                bg-green-600 text-white
                                            @else
                                                bg-red-600 text-white
                                            @endif">
                                            @if($promotionDetails['training_status'] === 'exempt')
                                                <i class="fas fa-star ml-1"></i>
                                            @elseif($promotionDetails['has_training_requirement'])
                                                <i class="fas fa-check-circle ml-1"></i>
                                            @else
                                                <i class="fas fa-exclamation-triangle ml-1"></i>
                                            @endif
                                            {{ $promotionDetails['training_status_text'] }}
                                        </span>
                                    </div>
                                    @if($promotionDetails['training_status'] === 'missing')
                                        <p class="mt-2 text-xs text-red-700">
                                            <i class="fas fa-info-circle ml-1"></i>
                                            يجب إكمال دورة تدريبية واحدة على الأقل خلال الدرجة الحالية للاستحقاق
                                        </p>
                                    @elseif($promotionDetails['training_status'] === 'exempt')
                                        <p class="mt-2 text-xs text-purple-700">
                                            <i class="fas fa-info-circle ml-1"></i>
                                            حملة الماجستير والدكتوراه معفيون من شرط الدورة التدريبية
                                        </p>
                                    @elseif($promotionDetails['training_status'] === 'completed' && isset($promotionDetails['training_course_code']))
                                        <div class="mt-2 text-xs text-green-700 space-y-1">
                                            <p>
                                                <i class="fas fa-hashtag ml-1"></i>
                                                <span class="font-medium">العدد:</span>
                                                {{ $promotionDetails['training_course_code'] }}
                                            </p>
                                            <p>
                                                <i class="fas fa-calendar-check ml-1"></i>
                                                <span class="font-medium">تاريخ الإكمال:</span>
                                                {{ \Carbon\Carbon::parse($promotionDetails['training_completion_date'])->format('Y-m-d') }}
                                            </p>
                                        </div>
                                    @endif
                                </div>
                            @endif

                            {{-- تفاصيل الحساب --}}
                            @if(isset($promotionDetails['grade_start_date']))
                                <details class="mt-3">
                                    <summary class="cursor-pointer text-blue-600 hover:text-blue-800 font-medium">
                                        📊 تفاصيل الحساب
                                    </summary>
                                    <div class="mt-3 p-3 bg-gray-50 rounded text-xs space-y-1">
                                        <p><strong>تاريخ بداية الدرجة:</strong> {{ $promotionDetails['grade_start_date'] }}
                                            <span class="text-gray-500">({{ $promotionDetails['grade_start_date_source'] }})</span>
                                        </p>
                                        <p><strong>الأشهر المطلوبة:</strong> {{ $promotionDetails['required_base_months'] }} شهر</p>
                                        <p><strong>القدم (كتب شكر):</strong>
                                            <span class="text-green-600 font-bold">-{{ $promotionDetails['appreciation_credit_months'] }}</span> شهر
                                        </p>
                                        <p><strong>التأخير (عقوبات):</strong>
                                            <span class="text-red-600 font-bold">+{{ $promotionDetails['penalty_delay_months'] }}</span> شهر
                                        </p>
                                        <hr class="my-2">
                                        <p class="font-bold">المعادلة: {{ $promotionDetails['calculation_formula'] }}</p>
                                        @if($promotionDetails['leave_excluded_months'] > 0)
                                            <p class="text-orange-600">
                                                <strong>⚠️ إجازات مؤثرة:</strong> +{{ $promotionDetails['leave_excluded_months'] }} شهر
                                            </p>
                                        @endif
                                    </div>
                                </details>
                            @endif
                        </div>
                    @endif
                </div>

            </div>

            {{-- كتب الشكر + العقوبات --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                {{-- كتب الشكر --}}
                <div class="bg-white shadow rounded-lg p-6">
                    <h3 class="text-lg font-semibold mb-4">كتب الشكر</h3>

                    <div class="grid grid-cols-3 gap-4 mb-4 text-center">
                        <div class="p-3 bg-yellow-50 rounded">
                            <div class="text-xl font-bold">{{ $appreciationStats['total_count'] }}</div>
                            <div class="text-xs text-gray-600">إجمالي الكتب</div>
                        </div>

                        <div class="p-3 bg-blue-50 rounded">
                            <div class="text-xl font-bold">{{ $appreciationStats['this_year'] }}</div>
                            <div class="text-xs text-gray-600">هذا العام</div>
                        </div>

                        <div class="p-3 bg-green-50 rounded">
                            <div class="text-xl font-bold
                                {{ $appreciationStats['total_months'] > 0 ? 'text-green-600' : 'text-gray-400' }}">
                                {{ $appreciationStats['total_months'] }}
                            </div>
                            <div class="text-xs text-gray-600">أشهر قدم متاحة</div>
                        </div>
                    </div>

                    {{-- قائمة كتب الشكر --}}
                    @if(count($appreciationLetters) > 0)
                        <div class="mt-4 space-y-2 max-h-96 overflow-y-auto">
                            <h4 class="text-sm font-semibold text-gray-700 mb-2 border-b pb-1">قائمة كتب الشكر</h4>
                            @foreach($appreciationLetters as $letter)
                                <div class="p-3 bg-yellow-50 rounded text-sm border-r-2
                                    {{ $letter['usage']['is_used'] ? 'border-red-400' : 'border-green-400' }}">
                                    <div class="flex justify-between items-start mb-1">
                                        <span class="font-semibold text-gray-800">{{ $letter['title'] }}</span>
                                        <span class="text-xs text-gray-500">{{ $letter['year'] }}</span>
                                    </div>
                                    <div class="text-xs text-gray-600">
                                        <span>التاريخ: {{ $letter['letter_date'] }}</span>
                                        <span class="mx-2">•</span>
                                        <span>رقم الكتاب: {{ $letter['letter_number'] }}</span>
                                    </div>
                                    <div class="mt-1 text-xs">
                                        @if($letter['usage']['is_used'])
                                            <span class="text-red-600 font-semibold">
                                                ✓ مستخدم في:
                                                {{ $letter['usage']['used_for_allowance'] ? 'علاوة' : '' }}
                                                {{ $letter['usage']['used_for_allowance'] && $letter['usage']['used_for_promotion'] ? '،' : '' }}
                                                {{ $letter['usage']['used_for_promotion'] ? 'ترفيع' : '' }}
                                            </span>
                                        @else
                                            <span class="text-green-600 font-semibold">✓ متاح للاستخدام</span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-gray-500 text-center py-4 text-sm">لا توجد كتب شكر</p>
                    @endif
                </div>

                {{-- العقوبات --}}
                <div class="bg-white shadow rounded-lg p-6">
                    <h3 class="text-lg font-semibold mb-4">العقوبات</h3>

                    <div class="grid grid-cols-3 gap-4 mb-4 text-center">
                        <div class="p-3 bg-red-50 rounded">
                            <div class="text-xl font-bold">{{ $penaltyStats['total_penalties'] }}</div>
                            <div class="text-xs text-gray-600">إجمالي العقوبات</div>
                        </div>

                        <div class="p-3 bg-orange-50 rounded">
                            <div class="text-xl font-bold">{{ $penaltyStats['active_penalties'] }}</div>
                            <div class="text-xs text-gray-600">النافذة</div>
                        </div>

                        <div class="p-3 bg-gray-50 rounded">
                            <div class="text-xl font-bold">{{ $penaltyStats['total_delay_months'] }}</div>
                            <div class="text-xs text-gray-600">أشهر تأخير</div>
                        </div>
                    </div>

                    {{-- قائمة العقوبات --}}
                    @if(isset($penalties) && $penalties->count() > 0)
                        <div class="mt-4 space-y-2 max-h-96 overflow-y-auto">
                            <h4 class="text-sm font-semibold text-gray-700 mb-2 border-b pb-1">قائمة العقوبات</h4>
                            @foreach($penalties as $penalty)
                                @php
                                    $statusColor = match($penalty->status) {
                                        'active' => 'red',
                                        'expired' => 'yellow',
                                        'cancelled' => 'gray',
                                        default => 'gray'
                                    };
                                    $statusText = match($penalty->status) {
                                        'active' => 'نافذة',
                                        'expired' => 'منتهية',
                                        'cancelled' => 'ملغاة',
                                        default => 'غير معروف'
                                    };
                                @endphp
                                <div class="p-3 bg-{{ $statusColor }}-50 rounded text-sm border-r-2 border-{{ $statusColor }}-400">
                                    <div class="flex justify-between items-start mb-1">
                                        <span class="font-semibold text-gray-800">{{ $penalty->penaltyType->penalty_name ?? 'عقوبة' }}</span>
                                        <span class="px-2 py-0.5 rounded text-xs bg-{{ $statusColor }}-600 text-white">
                                            {{ $statusText }}
                                        </span>
                                    </div>
                                    <div class="text-xs text-gray-600">
                                        <span>التاريخ: {{ \Carbon\Carbon::parse($penalty->penalty_date)->format('Y-m-d') }}</span>
                                        <span class="mx-2">•</span>
                                        <span>التأخير: {{ $penalty->calculated_delay_months }} شهر</span>
                                    </div>
                                    @if($penalty->penalty_order_number)
                                        <div class="text-xs text-gray-500 mt-1">
                                            رقم الأمر: {{ $penalty->penalty_order_number }}
                                        </div>
                                    @endif
                                    @if($penalty->cancellation_date)
                                        <div class="text-xs text-gray-500 mt-1">
                                            تاريخ الإلغاء: {{ \Carbon\Carbon::parse($penalty->cancellation_date)->format('Y-m-d') }}
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-gray-500 text-center py-4 text-sm">لا توجد عقوبات</p>
                    @endif
                </div>

            </div>

            {{-- الإجازات --}}
            <div class="bg-white shadow rounded-lg p-6">
                <h3 class="text-lg font-semibold mb-4">الإجازات</h3>

                <div class="grid grid-cols-3 gap-4 mb-4 text-center">
                    <div class="p-3 bg-blue-50 rounded">
                        <div class="text-xl font-bold">{{ $leaveStats['total_leaves'] }}</div>
                        <div class="text-xs text-gray-600">إجمالي</div>
                    </div>

                    <div class="p-3 bg-green-50 rounded">
                        <div class="text-xl font-bold">{{ $leaveStats['annual_leaves'] }}</div>
                        <div class="text-xs text-gray-600">سنوية</div>
                    </div>

                    <div class="p-3 bg-yellow-50 rounded">
                        <div class="text-xl font-bold">{{ $leaveStats['sick_leaves'] }}</div>
                        <div class="text-xs text-gray-600">مرضية</div>
                    </div>
                </div>

                {{-- قائمة جميع الإجازات --}}
                @if ($leaves->count() > 0)
                    <div class="mt-4 space-y-2 max-h-96 overflow-y-auto">
                        <h4 class="text-sm font-semibold text-gray-700 mb-2 border-b pb-1">قائمة الإجازات</h4>
                        @foreach ($leaves as $leave)
                            @php
                                $statusColor = match($leave->status) {
                                    'active' => $leave->release_date ? 'purple' : 'orange',
                                    'completed' => 'green',
                                    'cancelled' => 'gray',
                                    default => 'blue'
                                };
                                $statusText = match($leave->status) {
                                    'active' => $leave->release_date ? 'نشطة (منفكة)' : 'نشطة (بانتظار الانفكاك)',
                                    'completed' => 'مكتملة',
                                    'cancelled' => 'ملغاة',
                                    default => 'غير معروف'
                                };
                            @endphp
                            <div class="p-3 bg-{{ $statusColor }}-50 rounded text-sm border-r-2 border-{{ $statusColor }}-400">
                                <div class="flex justify-between items-start mb-1">
                                    <span class="font-semibold text-gray-800">{{ $leave->leaveType?->name ?? 'إجازة' }}</span>
                                    <span class="px-2 py-0.5 rounded text-xs bg-{{ $statusColor }}-600 text-white">
                                        {{ $statusText }}
                                    </span>
                                </div>
                                <div class="text-xs text-gray-600">
                                    <span>من: {{ $leave->start_date ? \Carbon\Carbon::parse($leave->start_date)->format('Y-m-d') : 'غير محدد' }}</span>
                                    <span class="mx-2">•</span>
                                    <span>إلى: {{ $leave->end_date ? \Carbon\Carbon::parse($leave->end_date)->format('Y-m-d') : 'غير محدد' }}</span>
                                </div>
                                @if($leave->release_date)
                                    <div class="text-xs text-gray-500 mt-1">
                                        <span>تاريخ الانفكاك: {{ \Carbon\Carbon::parse($leave->release_date)->format('Y-m-d') }}</span>
                                        @if($leave->return_date)
                                            <span class="mx-2">•</span>
                                            <span>تاريخ المباشرة: {{ \Carbon\Carbon::parse($leave->return_date)->format('Y-m-d') }}</span>
                                        @endif
                                    </div>
                                @endif
                                @if($leave->hasReleaseOrder())
                                    <div class="text-xs text-blue-600 mt-1 font-semibold">
                                        المدة: {{ $leave->getDurationInDays() }} يوم
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-gray-500 text-center py-4 text-sm">لا توجد إجازات</p>
                @endif
            </div>

            {{-- المسار المستقبلي للموظف --}}
            @if(isset($futureCareerPath) && count($futureCareerPath['steps']) > 0)
            <div class="bg-white shadow-lg rounded-lg p-6">
                <h3 class="text-xl font-bold text-gray-800 mb-4 flex items-center gap-2">
                    <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                    </svg>
                    المسار الوظيفي المستقبلي
                </h3>

                {{-- ملخص المسار --}}
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
                    <div class="bg-blue-50 rounded-lg p-4 text-center">
                        <div class="text-2xl font-bold text-blue-600">{{ $futureCareerPath['current_position']['grade_name'] }}</div>
                        <div class="text-xs text-gray-600">الدرجة الحالية</div>
                    </div>
                    <div class="bg-purple-50 rounded-lg p-4 text-center">
                        <div class="text-2xl font-bold text-purple-600">{{ $futureCareerPath['max_promotion_grade_name'] ?? 'بلا حد' }}</div>
                        <div class="text-xs text-gray-600">الحد الأقصى للترفيع</div>
                    </div>
                    <div class="bg-green-50 rounded-lg p-4 text-center">
                        <div class="text-2xl font-bold text-green-600">{{ $futureCareerPath['total_steps'] }}</div>
                        <div class="text-xs text-gray-600">خطوة مستقبلية</div>
                    </div>
                    <div class="bg-yellow-50 rounded-lg p-4 text-center">
                        <div class="text-lg font-bold text-yellow-700">
                            @if($futureCareerPath['has_salary_limit'])
                                {{ number_format($futureCareerPath['absolute_max_salary']) }}
                            @else
                                ∞
                            @endif
                        </div>
                        <div class="text-xs text-gray-600">الراتب الأقصى</div>
                    </div>
                </div>

                {{-- تفاصيل حدود الترفيع --}}
                @if(isset($promotionDetails['promotion_limit']) && $promotionDetails['promotion_limit']['max_job_grade'])
                <div class="mb-4 p-3 bg-amber-50 border border-amber-200 rounded-lg">
                    <div class="flex items-center gap-2 text-amber-800">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                        </svg>
                        <span class="font-semibold">حد الترفيع: {{ $promotionDetails['promotion_limit']['reason'] }}</span>
                    </div>
                </div>
                @endif

                {{-- جدول الخطوات المستقبلية --}}
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-100">
                            <tr>
                                <th class="px-3 py-2 text-right">#</th>
                                <th class="px-3 py-2 text-right">النوع</th>
                                <th class="px-3 py-2 text-right">الدرجة</th>
                                <th class="px-3 py-2 text-right">المرحلة</th>
                                <th class="px-3 py-2 text-right">تاريخ الاستحقاق</th>
                                <th class="px-3 py-2 text-right">الراتب</th>
                                <th class="px-3 py-2 text-right">الزيادة</th>
                                <th class="px-3 py-2 text-right">ملاحظات</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @foreach($futureCareerPath['steps'] as $step)
                            <tr class="{{ $step['type'] == 'promotion' ? 'bg-green-50' : ($step['type'] == 'allowance_after_limit' ? 'bg-purple-50' : 'bg-blue-50') }}">
                                <td class="px-3 py-2 font-semibold">{{ $step['step'] }}</td>
                                <td class="px-3 py-2">
                                    @if($step['type'] == 'promotion')
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-green-200 text-green-800">
                                            ↑ ترفيع
                                        </span>
                                    @elseif($step['type'] == 'allowance_after_limit')
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-purple-200 text-purple-800">
                                            + علاوة
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-blue-200 text-blue-800">
                                            + علاوة
                                        </span>
                                    @endif
                                </td>
                                <td class="px-3 py-2 font-semibold">{{ $step['grade_name'] }}</td>
                                <td class="px-3 py-2">{{ $step['stage'] }}</td>
                                <td class="px-3 py-2 text-gray-600">{{ $step['due_date'] ?? '-' }}</td>
                                <td class="px-3 py-2 font-mono">{{ number_format($step['salary']) }}</td>
                                <td class="px-3 py-2 text-green-600 font-mono">+{{ number_format($step['salary_increase']) }}</td>
                                <td class="px-3 py-2 text-xs">
                                    @if($step['note'])
                                        <span class="{{ str_contains($step['note'], '⛔') ? 'text-red-600 font-semibold' : (str_contains($step['note'], '∞') ? 'text-purple-600 font-semibold' : 'text-gray-600') }}">
                                            {{ $step['note'] }}
                                        </span>
                                    @endif
                                    @if(isset($step['allowance_source_grade_name']))
                                        <span class="text-gray-500">(من {{ $step['allowance_source_grade_name'] }})</span>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- ملخص نهائي --}}
                @if($futureCareerPath['final_position'])
                <div class="mt-4 p-4 bg-gradient-to-r from-purple-100 to-blue-100 rounded-lg">
                    <div class="flex items-center justify-between">
                        <div>
                            <span class="text-gray-600">النهاية المتوقعة:</span>
                            <span class="font-bold text-purple-800">
                                الدرجة {{ $futureCareerPath['final_position']['grade_name'] }} - المرحلة {{ $futureCareerPath['final_position']['stage'] }}
                            </span>
                        </div>
                        <div class="text-left">
                            <span class="text-gray-600">الراتب:</span>
                            <span class="font-bold text-green-700 text-lg">{{ number_format($futureCareerPath['final_position']['salary']) }} دينار</span>
                            @if(!$futureCareerPath['has_salary_limit'])
                                <span class="text-purple-600 text-sm">(يستمر ∞)</span>
                            @endif
                        </div>
                    </div>
                </div>
                @endif
            </div>
            @endif

            {{-- السجل التاريخي للعلاوات والترفيعات والتسريعات --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

                {{-- سجل العلاوات --}}
                <div class="bg-white shadow rounded-lg p-6">
                    <h3 class="text-lg font-semibold mb-4 border-b pb-2">سجل العلاوات</h3>

                    @if ($allowanceHistory->count() > 0)
                        <div class="space-y-2 max-h-96 overflow-y-auto">
                            @foreach ($allowanceHistory as $history)
                                <div class="p-3 bg-blue-50 rounded text-sm">
                                    <div class="flex justify-between items-start mb-1">
                                        <span class="font-semibold text-blue-700">
                                            من المرحلة {{ $history->from_career_stage }} → {{ $history->to_career_stage }}
                                        </span>
                                        <span class="text-gray-500 text-xs">
                                            {{ \Carbon\Carbon::parse($history->allowance_date)->format('Y-m-d') }}
                                        </span>
                                    </div>
                                    <div class="text-gray-600 text-xs">
                                        الراتب: {{ number_format($history->old_salary) }} ← {{ number_format($history->new_salary) }} دينار
                                        @if ($history->to_career_stage > 11)
                                            <span class="text-green-600 font-semibold">(مرحلة إضافية)</span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-gray-500 text-center py-8">لا يوجد سجل علاوات</p>
                    @endif
                </div>

                {{-- سجل الترفيعات --}}
                <div class="bg-white shadow rounded-lg p-6">
                    <h3 class="text-lg font-semibold mb-4 border-b pb-2">سجل الترفيعات</h3>

                    @if ($promotionHistory->count() > 0)
                        <div class="space-y-2 max-h-96 overflow-y-auto">
                            @foreach ($promotionHistory as $history)
                                <div class="p-3 bg-green-50 rounded text-sm">
                                    <div class="flex justify-between items-start mb-1">
                                        <span class="font-semibold text-green-700">
                                            من الدرجة {{ $history->from_job_grade }} → {{ $history->to_job_grade }}
                                        </span>
                                        <span class="text-gray-500 text-xs">
                                            {{ \Carbon\Carbon::parse($history->promotion_date)->format('Y-m-d') }}
                                        </span>
                                    </div>
                                    <div class="text-gray-600 text-xs">
                                        الراتب: {{ number_format($history->old_salary) }} ← {{ number_format($history->new_salary) }} دينار
                                    </div>
                                    <div class="text-gray-500 text-xs">
                                        المرحلة: {{ $history->from_career_stage }} → {{ $history->to_career_stage }}
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-gray-500 text-center py-8">لا يوجد سجل ترفيعات</p>
                    @endif
                </div>

                {{-- سجل التسريعات --}}
                <div class="bg-white shadow rounded-lg p-6">
                    <h3 class="text-lg font-semibold mb-4 border-b pb-2">سجل التسريعات</h3>

                    @if (isset($accelerationSteps) && $accelerationSteps['has_acceleration'] && count($accelerationSteps['accelerations']) > 0)
                        <div class="space-y-2 max-h-96 overflow-y-auto">
                            @foreach ($accelerationSteps['accelerations'] as $acceleration)
                                @php
                                    $statusColor = match($acceleration->status) {
                                        'executed' => 'purple',
                                        'eligible' => 'green',
                                        'pending' => 'orange',
                                        'cancelled' => 'gray',
                                        default => 'gray'
                                    };
                                    $statusText = match($acceleration->status) {
                                        'executed' => 'تم التنفيذ',
                                        'eligible' => 'مستحق',
                                        'pending' => 'قيد الانتظار',
                                        'cancelled' => 'ملغي',
                                        default => 'غير معروف'
                                    };
                                @endphp
                                <div class="p-3 bg-{{ $statusColor }}-50 rounded text-sm border-r-2 border-{{ $statusColor }}-400">
                                    <div class="flex justify-between items-start mb-1">
                                        <span class="font-semibold text-{{ $statusColor }}-700">
                                            ⚡ الخطوة {{ $acceleration->acceleration_step }}
                                        </span>
                                        <span class="text-xs px-2 py-0.5 rounded-full bg-{{ $statusColor }}-600 text-white">
                                            {{ $statusText }}
                                        </span>
                                    </div>
                                    <div class="text-gray-600 text-xs mb-1">
                                        من الدرجة {{ $acceleration->from_job_grade }} → {{ $acceleration->to_job_grade }}
                                    </div>
                                    <div class="text-gray-500 text-xs">
                                        تاريخ الاستحقاق: {{ \Carbon\Carbon::parse($acceleration->eligibility_date)->format('Y-m-d') }}
                                    </div>
                                    @if($acceleration->status === 'executed' && $acceleration->execution_date)
                                        <div class="text-{{ $statusColor }}-600 text-xs mt-1">
                                            تاريخ التنفيذ: {{ \Carbon\Carbon::parse($acceleration->execution_date)->format('Y-m-d') }}
                                        </div>
                                    @endif
                                    <div class="text-xs mt-1">
                                        الدورة التدريبية:
                                        <span class="{{ $acceleration->training_course_completed ? 'text-green-600' : 'text-red-600' }}">
                                            {{ $acceleration->training_course_completed ? '✓ مكتملة' : '✗ غير مكتملة' }}
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-gray-500 text-center py-8">لا يوجد سجل تسريعات</p>
                    @endif
                </div>

            </div>

            {{-- آخر الحركات --}}
            <div class="bg-white shadow rounded-lg p-6">
                <h3 class="text-lg font-semibold mb-4">آخر الحركات</h3>

                @if ($recentActivities->count())
                    <div class="space-y-3">
                        @foreach ($recentActivities as $act)
                            <div class="flex justify-between border-b pb-2">
                                <div>
                                    <div class="font-semibold">{{ $act['title'] }}</div>
                                    <div class="text-gray-600 text-sm">{{ $act['description'] }}</div>
                                </div>
                                <span
                                    class="text-gray-500 text-xs">{{ \Carbon\Carbon::parse($act['date'])->format('Y-m-d') }}</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-gray-500 text-center py-4">لا توجد بيانات</p>
                @endif
            </div>

        </div>
    </div>

</x-app-layout>
