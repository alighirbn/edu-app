<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('إلغاء العقوبة بموجب كتاب شكر (المادة 21)') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">

                    {{-- معلومات العقوبة --}}
                    <div class="mb-6 p-4 bg-red-50 rounded-lg border border-red-200">
                        <h3 class="font-semibold text-lg mb-3 text-red-800">العقوبة المراد إلغاؤها:</h3>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <p class="text-sm text-gray-600">الموظف:</p>
                                <p class="font-semibold">{{ $penalty->employee->full_name }}</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">الرقم الوظيفي:</p>
                                <p class="font-semibold">{{ $penalty->employee->job_number }}</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">نوع العقوبة:</p>
                                <p class="font-semibold">{{ $penalty->penaltyType->penalty_name }}</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">تاريخ العقوبة:</p>
                                <p class="font-semibold">{{ $penalty->penalty_date->format('Y-m-d') }}</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">رقم الأمر:</p>
                                <p class="font-semibold">{{ $penalty->penalty_order_number }}</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">التأخير:</p>
                                <p class="font-semibold">{{ $penalty->calculated_delay_months }} شهر</p>
                            </div>
                        </div>
                    </div>

                    {{-- معلومات الإلغاء --}}
                    <div class="mb-6 p-4 bg-blue-50 rounded-lg border border-blue-200">
                        <h3 class="font-semibold text-lg mb-2 text-blue-800">متطلبات الإلغاء (المادة 21 ثانياً):</h3>
                        <div class="flex items-center gap-3">
                            <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <p class="text-gray-700">
                                يتطلب إلغاء عقوبة <strong>{{ $penalty->penaltyType->penalty_name }}</strong>:
                                <span class="font-bold text-blue-700">{{ $appreciationInfo['required_count'] }}</span>
                                {{ $appreciationInfo['required_count'] == 1 ? 'كتاب شكر' : 'كتاب شكر' }}
                            </p>
                        </div>
                    </div>

                    @if (!$appreciationInfo['can_cancel'])
                        {{-- لا توجد كتب شكر كافية --}}
                        <div class="mb-6 p-4 bg-yellow-50 rounded-lg border border-yellow-300">
                            <div class="flex items-start gap-3">
                                <svg class="w-6 h-6 text-yellow-600 flex-shrink-0 mt-0.5" fill="none"
                                    stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                </svg>
                                <div>
                                    <h4 class="font-semibold text-yellow-800 mb-1">تعذر إلغاء العقوبة</h4>
                                    <p class="text-yellow-700">{{ $appreciationInfo['reason'] }}</p>
                                    @if ($appreciationInfo['available']->count() > 0)
                                        <p class="text-sm text-yellow-600 mt-2">
                                            كتب الشكر المتاحة: {{ $appreciationInfo['available']->count() }}
                                            (يحتاج: {{ $appreciationInfo['required_count'] }})
                                        </p>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="flex justify-end">
                            <a href="{{ route('hr.penalties.show', $penalty->id) }}"
                                class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 transition">
                                {{ __('رجوع') }}
                            </a>
                        </div>
                    @else
                        {{-- اختيار كتب الشكر --}}
                        <form method="POST" action="{{ route('hr.penalties.cancel-by-appreciation', $penalty->id) }}"
                            id="cancellationForm">
                            @csrf

                            <div class="mb-6">
                                <div class="flex items-center justify-between mb-3">
                                    <h3 class="font-semibold text-lg">اختر كتب الشكر لإلغاء العقوبة:</h3>
                                    <span class="text-sm text-gray-600">
                                        المتاحة: <strong
                                            class="text-green-600">{{ $appreciationInfo['available']->count() }}</strong>
                                    </span>
                                </div>

                                <div class="space-y-3 max-h-96 overflow-y-auto border rounded-lg p-4 bg-gray-50">
                                    @forelse($appreciationInfo['available'] as $letter)
                                        <label
                                            class="flex items-start gap-3 p-3 bg-white rounded-lg border border-gray-200 hover:border-blue-400 hover:bg-blue-50 cursor-pointer transition duration-150">
                                            <input type="checkbox" name="letter_ids[]" value="{{ $letter->id }}"
                                                class="mt-1 rounded border-gray-300 text-blue-600 focus:ring-blue-500 appreciation-checkbox"
                                                data-letter-id="{{ $letter->id }}">

                                            <div class="flex-1">
                                                <div class="flex items-start justify-between">
                                                    <div>
                                                        <p class="font-semibold text-gray-900">{{ $letter->title }}</p>
                                                        <div class="mt-1 flex items-center gap-4 text-sm text-gray-600">
                                                            <span>رقم: {{ $letter->letter_number }}</span>
                                                            <span>•</span>
                                                            <span>التاريخ:
                                                                {{ $letter->letter_date->format('Y-m-d') }}</span>
                                                            <span>•</span>
                                                            <span>السنة: {{ $letter->year }}</span>
                                                        </div>
                                                        @if ($letter->letter_category === 'prime_minister')
                                                            <span
                                                                class="inline-flex items-center mt-2 px-2.5 py-0.5 rounded-full text-xs font-medium bg-purple-100 text-purple-800">
                                                                كتاب شكر من رئيس الوزراء (6 أشهر قدم)
                                                            </span>
                                                        @else
                                                            <span
                                                                class="inline-flex items-center mt-2 px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                                                كتاب شكر عادي (شهر واحد قدم)
                                                            </span>
                                                        @endif
                                                    </div>
                                                    <span
                                                        class="text-xs text-green-600 font-medium bg-green-50 px-2 py-1 rounded">
                                                        متاح
                                                    </span>
                                                </div>
                                                @if ($letter->notes)
                                                    <p class="mt-2 text-sm text-gray-500">{{ $letter->notes }}</p>
                                                @endif
                                            </div>
                                        </label>
                                    @empty
                                        <div class="text-center py-8 text-gray-500">
                                            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none"
                                                stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                            </svg>
                                            <p class="mt-2">لا توجد كتب شكر متاحة</p>
                                        </div>
                                    @endforelse
                                </div>

                                <x-input-error :messages="$errors->get('letter_ids')" class="mt-2" />

                                {{-- عداد الاختيار --}}
                                <div class="mt-3 p-3 bg-blue-50 rounded-lg border border-blue-200">
                                    <div class="flex items-center justify-between">
                                        <span class="text-sm text-gray-700">عدد كتب الشكر المحددة:</span>
                                        <span class="text-lg font-bold text-blue-700" id="selectedCount">0</span>
                                    </div>
                                    <div class="mt-2 flex items-center gap-2">
                                        <div class="flex-1 bg-gray-200 rounded-full h-2">
                                            <div class="bg-blue-600 h-2 rounded-full transition-all duration-300"
                                                id="progressBar" style="width: 0%"></div>
                                        </div>
                                        <span class="text-xs text-gray-600">من
                                            {{ $appreciationInfo['required_count'] }}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-6">
                                <x-input-label for="cancellation_order_number" :value="__('رقم أمر الإلغاء')" />
                                <x-text-input id="cancellation_order_number" type="text"
                                    name="cancellation_order_number" class="block mt-1 w-full" :value="old('cancellation_order_number')"
                                    required />
                                <x-input-error :messages="$errors->get('cancellation_order_number')" class="mt-2" />
                            </div>

                            <div class="flex items-center justify-end gap-4">
                                <a href="{{ route('hr.penalties.show', $penalty->id) }}"
                                    class="inline-flex items-center px-4 py-2 bg-gray-300 border border-transparent rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-400 transition">
                                    {{ __('إلغاء') }}
                                </a>

                                <button type="submit" id="submitBtn" disabled
                                    class="inline-flex items-center px-4 py-2 bg-green-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-green-700 disabled:opacity-50 disabled:cursor-not-allowed transition">
                                    {{ __('تأكيد إلغاء العقوبة بالشكر') }}
                                </button>
                            </div>
                        </form>
                    @endif

                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const requiredCount = {{ $appreciationInfo['required_count'] }};
            const checkboxes = document.querySelectorAll('.appreciation-checkbox');
            const selectedCountEl = document.getElementById('selectedCount');
            const progressBar = document.getElementById('progressBar');
            const submitBtn = document.getElementById('submitBtn');

            function updateSelection() {
                const selectedCount = document.querySelectorAll('.appreciation-checkbox:checked').length;

                // تحديث العداد
                selectedCountEl.textContent = selectedCount;

                // تحديث شريط التقدم
                const progress = Math.min((selectedCount / requiredCount) * 100, 100);
                progressBar.style.width = progress + '%';

                // تفعيل/تعطيل زر الإرسال
                if (selectedCount >= requiredCount) {
                    submitBtn.disabled = false;
                    progressBar.classList.remove('bg-blue-600');
                    progressBar.classList.add('bg-green-600');
                } else {
                    submitBtn.disabled = true;
                    progressBar.classList.remove('bg-green-600');
                    progressBar.classList.add('bg-blue-600');
                }

                // منع اختيار أكثر من المطلوب
                if (selectedCount >= requiredCount) {
                    checkboxes.forEach(cb => {
                        if (!cb.checked) {
                            cb.disabled = true;
                            cb.closest('label').classList.add('opacity-50', 'cursor-not-allowed');
                        }
                    });
                } else {
                    checkboxes.forEach(cb => {
                        cb.disabled = false;
                        cb.closest('label').classList.remove('opacity-50', 'cursor-not-allowed');
                    });
                }
            }

            // إضافة مستمع لكل checkbox
            checkboxes.forEach(checkbox => {
                checkbox.addEventListener('change', updateSelection);
            });

            // تحديث أولي
            updateSelection();
        });
    </script>

</x-app-layout>
