<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            أمر {{ $movement->type_label }} رقم {{ $movement->order_number }}
        </h2>
    </x-slot>

    @php
        $emp = $movement->employee;
        $input = 'mt-1 block w-full border-gray-300 rounded-md shadow-sm';
        $steps = [
            ['الأمر', $movement->order_date, $movement->order_number],
            ['الانفكاك', $movement->release_date, $movement->release_order_number],
            ['المباشرة', $movement->commencement_date, $movement->commencement_order_number],
        ];
        if ($movement->isTemporary()) {
            $steps[] = ['الانتهاء', $movement->end_date, $movement->end_order_number];
        }
    @endphp

    <div class="py-12">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
            @include('ges._nav')

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                <div class="md:col-span-2 bg-white shadow-sm sm:rounded-lg p-6">
                    <div class="flex justify-between items-start mb-4">
                        <div>
                            <div class="text-lg font-semibold">{{ $emp?->full_name }}</div>
                            <div class="text-sm text-gray-500">{{ $emp?->job_number }} · {{ $emp?->get_job_title?->job_title }}</div>
                        </div>
                        <span class="px-3 py-1 rounded-full text-sm bg-gray-100">{{ $movement->status_label }}</span>
                    </div>

                    <dl class="grid grid-cols-2 gap-3 text-sm">
                        <dt class="text-gray-500">من</dt>
                        <dd class="font-semibold">{{ $movement->fromFacility?->name ?? '—' }}</dd>
                        <dt class="text-gray-500">إلى</dt>
                        <dd class="font-semibold">{{ $movement->toFacility?->name }}</dd>
                        @if ($movement->expected_end_date)
                            <dt class="text-gray-500">الانتهاء المتوقع</dt>
                            <dd>{{ $movement->expected_end_date->format('Y-m-d') }}</dd>
                        @endif
                        @if ($movement->cancellation_reason)
                            <dt class="text-gray-500">سبب الإلغاء</dt>
                            <dd class="text-red-600">{{ $movement->cancellation_reason }}</dd>
                        @endif
                        @if ($movement->notes)
                            <dt class="text-gray-500">ملاحظات</dt>
                            <dd>{{ $movement->notes }}</dd>
                        @endif
                        <dt class="text-gray-500">أدخله</dt>
                        <dd>{{ $movement->creator?->name ?? '—' }}</dd>
                    </dl>

                    {{-- خط المراحل --}}
                    <div class="mt-6 grid gap-2" style="grid-template-columns: repeat({{ count($steps) }}, minmax(0, 1fr))">
                        @foreach ($steps as [$label, $date, $number])
                            <div class="p-3 rounded border text-center {{ $date ? 'bg-green-50 border-green-300' : 'bg-gray-50 border-gray-200' }}">
                                <div class="font-semibold text-sm">{{ $label }}</div>
                                <div class="text-xs mt-1">{{ $date?->format('Y-m-d') ?? 'لم يُسجّل' }}</div>
                                @if ($number)
                                    <div class="text-xs text-gray-500">{{ $number }}</div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="bg-white shadow-sm sm:rounded-lg p-6 text-sm">
                    <h3 class="font-semibold mb-3">وضع الموظف الحالي</h3>
                    <p>الملاك: <strong>{{ $emp?->facility?->name ?? '—' }}</strong></p>
                    <p class="mt-1">التكليف: <strong>{{ $emp?->assignmentFacility?->name ?? '—' }}</strong></p>
                    <p class="mt-1">التنسيب: <strong>{{ $emp?->placementFacility?->name ?? '—' }}</strong></p>
                </div>
            </div>

            {{-- الإجراء التالي --}}
            <div class="bg-white shadow-sm sm:rounded-lg p-6 mb-6">
                @if ($movement->canRelease())
                    @can('ges-movements-release')
                        <h3 class="font-semibold mb-3">تسجيل الانفكاك من {{ $movement->fromFacility?->name }}</h3>
                        <form method="POST" action="{{ route('ges.movements.release', $movement->id) }}" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                            @csrf
                            <div><label class="text-sm">تاريخ الانفكاك *</label>
                                <input type="date" name="release_date" required class="{{ $input }}" value="{{ old('release_date', now()->format('Y-m-d')) }}"></div>
                            <div><label class="text-sm">رقم كتاب الانفكاك</label>
                                <input type="text" name="release_order_number" class="{{ $input }}" value="{{ old('release_order_number') }}"></div>
                            <button class="px-4 py-2 bg-yellow-500 text-white rounded-md hover:bg-yellow-600">تسجيل الانفكاك</button>
                        </form>
                    @endcan
                @elseif ($movement->canCommence())
                    @can('ges-movements-commence')
                        <h3 class="font-semibold mb-3">تسجيل المباشرة في {{ $movement->toFacility?->name }}</h3>
                        <p class="text-xs text-gray-500 mb-3">
                            @if ($movement->type === 'transfer')
                                المباشرة تغيّر ملاك الموظف إلى الجهة الجديدة.
                            @else
                                المباشرة تسجّل مكان {{ $movement->type_label }} الموظف، وتنهي أي {{ $movement->type_label }} سابق نافذ له.
                            @endif
                        </p>
                        <form method="POST" action="{{ route('ges.movements.commence', $movement->id) }}" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                            @csrf
                            <div><label class="text-sm">تاريخ المباشرة *</label>
                                <input type="date" name="commencement_date" required class="{{ $input }}" value="{{ old('commencement_date', now()->format('Y-m-d')) }}"></div>
                            <div><label class="text-sm">رقم كتاب المباشرة</label>
                                <input type="text" name="commencement_order_number" class="{{ $input }}" value="{{ old('commencement_order_number') }}"></div>
                            <button class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700">تسجيل المباشرة</button>
                        </form>
                    @endcan
                @elseif ($movement->canEnd())
                    @can('ges-movements-end')
                        <h3 class="font-semibold mb-3">إنهاء ال{{ $movement->type_label }} والعودة للملاك</h3>
                        <form method="POST" action="{{ route('ges.movements.end', $movement->id) }}" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                            @csrf
                            <div><label class="text-sm">تاريخ الانتهاء *</label>
                                <input type="date" name="end_date" required class="{{ $input }}" value="{{ old('end_date', now()->format('Y-m-d')) }}"></div>
                            <div><label class="text-sm">رقم أمر الإنهاء</label>
                                <input type="text" name="end_order_number" class="{{ $input }}" value="{{ old('end_order_number') }}"></div>
                            <button class="px-4 py-2 bg-gray-700 text-white rounded-md hover:bg-gray-800">إنهاء</button>
                        </form>
                    @endcan
                @else
                    <p class="text-gray-500 text-sm">الأمر مكتمل، لا توجد إجراءات.</p>
                @endif

                @if ($movement->canCancel())
                    @can('ges-movements-cancel')
                        <form method="POST" action="{{ route('ges.movements.cancel', $movement->id) }}" class="mt-6 pt-4 border-t flex gap-3 items-end"
                            onsubmit="return confirm('إلغاء الأمر؟')">
                            @csrf
                            <div class="flex-1"><label class="text-sm">سبب الإلغاء *</label>
                                <input type="text" name="cancellation_reason" required class="{{ $input }}"></div>
                            <button class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700">إلغاء الأمر</button>
                        </form>
                    @endcan
                @endif
            </div>

            @if ($history->isNotEmpty())
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <h3 class="font-semibold mb-3">أوامر سابقة للموظف</h3>
                    @include('ges.movements._table', ['movements' => $history->each->setRelation('employee', $emp)])
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
