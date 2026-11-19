<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('تطبيق كتاب شكر متأخر') }} - {{ $employee->full_name }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <!-- الكتاب -->
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                    <div><span class="text-gray-500">رقم الكتاب:</span> <span class="font-semibold">{{ $letter->letter_number }}</span></div>
                    <div><span class="text-gray-500">تاريخ الكتاب:</span> <span class="font-semibold">{{ $letter->letter_date?->format('Y-m-d') }}</span></div>
                    <div><span class="text-gray-500">النوع:</span> <span class="font-semibold">{{ $letter->letter_category === 'prime_minister' ? (($plan['letter_months'] ?? 6) === 6 ? 'رئيس وزراء (6 أشهر)' : 'رئيس وزراء زايد عن الحد (شهر)') : 'اعتيادي (شهر)' }}</span></div>
                </div>
            </div>

            @if($plan['status'] === 'applicable')
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <div class="mb-4 p-4 rounded bg-blue-50 text-blue-900">
                        {{ $plan['message'] }}
                    </div>

                    <h3 class="font-semibold mb-3">التواريخ اللي راح تتغيّر</h3>
                    <table class="min-w-full divide-y divide-gray-200 text-sm mb-6">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-2 text-right text-gray-500">الحدث</th>
                                <th class="px-4 py-2 text-right text-gray-500">التاريخ الحالي</th>
                                <th class="px-4 py-2 text-right text-gray-500">التاريخ بعد التصويب</th>
                                <th class="px-4 py-2 text-right text-gray-500">الفرق</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($plan['shifts'] as $shift)
                                <tr>
                                    <td class="px-4 py-2">{{ $shift['label'] }}</td>
                                    <td class="px-4 py-2 text-gray-500">{{ $shift['old']->format('Y-m-d') }}</td>
                                    <td class="px-4 py-2 font-semibold text-green-700">{{ $shift['new']->format('Y-m-d') }}</td>
                                    <td class="px-4 py-2">− {{ $shift['months'] }} شهر</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <p class="text-xs text-gray-500 mb-6">
                        بعد التطبيق: الكتاب ينسجّل مستعمل لهذا الحدث، وتنعاد حسابات العلاوة والترفيع الجاية، والتغيير ينحفظ بسجل تصحيح البيانات.
                        فروقات الراتب بأثر رجعي ما يحسبها النظام.
                    </p>

                    <form method="POST" action="{{ route('hr.appreciation-letters.late.apply', [$letter->id, $employee->id]) }}">
                        @csrf
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                            <div>
                                <x-input-label for="order_number" :value="__('رقم أمر التصويب (اختياري)')" />
                                <x-text-input id="order_number" name="order_number" type="text" class="block mt-1 w-full" :value="old('order_number')" />
                            </div>
                            <div>
                                <x-input-label for="order_date" :value="__('تاريخ أمر التصويب (اختياري)')" />
                                <x-text-input id="order_date" name="order_date" type="date" class="block mt-1 w-full" :value="old('order_date')" />
                            </div>
                        </div>
                        <div class="flex gap-3">
                            <x-primary-button onclick="return confirm('تأكيد تطبيق الكتاب وتصويب التواريخ؟')">{{ __('تطبيق التصويب') }}</x-primary-button>
                            <a href="{{ route('hr.appreciation-letters.employee', $employee->id) }}" class="px-4 py-2 text-sm text-gray-600">رجوع</a>
                        </div>
                    </form>
                </div>
            @else
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <div class="p-4 rounded {{ $plan['status'] === 'over_cap' ? 'bg-amber-50 text-amber-900' : 'bg-gray-50 text-gray-700' }}">
                        {{ $plan['message'] }}
                        @isset($plan['event'])
                            <div class="mt-1 text-sm">({{ $plan['event']['label'] }} - {{ $plan['event']['date'] }})</div>
                        @endisset
                    </div>
                    <a href="{{ route('hr.appreciation-letters.employee', $employee->id) }}" class="inline-block mt-4 text-sm text-blue-600">رجوع لكتب الموظف</a>
                </div>
            @endif

        </div>
    </div>
</x-app-layout>
