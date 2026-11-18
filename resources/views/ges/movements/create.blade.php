<x-app-layout>
    @php $types = \App\Models\Ges\EmployeeMovement::TYPES; @endphp
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">أمر {{ $types[$type] }} جديد</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            @include('ges._nav')

            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <div class="mb-6 p-4 bg-blue-50 border-r-4 border-blue-400 rounded text-sm text-blue-800">
                    <ul class="list-disc list-inside space-y-1">
                        <li><strong>الأمر:</strong> يُحفظ بدون تغيير على الموظف.</li>
                        <li><strong>الانفكاك:</strong> من الجهة الحالية.</li>
                        <li><strong>المباشرة:</strong> بالجهة الجديدة، وهنا
                            @if ($type === 'transfer')
                                يتغيّر <strong>ملاك</strong> الموظف.
                            @else
                                يُسجّل مكان {{ $types[$type] }} الموظف، ويبقى ملاكه كما هو.
                            @endif
                        </li>
                        @if ($type !== 'transfer')
                            <li><strong>الإنهاء:</strong> يرجّع الموظف لملاكه.</li>
                        @endif
                    </ul>
                </div>

                <form method="POST" action="{{ route('ges.movements.store') }}" class="space-y-4">
                    @csrf

                    <div>
                        <label class="block text-sm font-medium text-gray-700">نوع الأمر *</label>
                        <div class="mt-1 flex gap-4">
                            @foreach ($types as $key => $label)
                                <label class="inline-flex items-center gap-1">
                                    <input type="radio" name="type" value="{{ $key }}" @checked(old('type', $type) === $key)
                                        onchange="window.location='{{ route('ges.movements.create') }}?type={{ $key }}'">
                                    {{ $label }}
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">الموظف *</label>
                        <select name="employee_id" class="mt-1 block w-full select2-employees" required>
                            @if ($employee)
                                <option value="{{ $employee->id }}" selected>{{ $employee->full_name }} ({{ $employee->job_number }})</option>
                            @endif
                        </select>
                        @if ($employee)
                            <p class="mt-1 text-xs text-gray-600">
                                الملاك: <strong>{{ $employee->facility?->name ?? '—' }}</strong>
                                @if ($employee->assignmentFacility) · مكلف إلى: <strong>{{ $employee->assignmentFacility->name }}</strong> @endif
                                @if ($employee->placementFacility) · منسب إلى: <strong>{{ $employee->placementFacility->name }}</strong> @endif
                            </p>
                        @endif
                        <p class="mt-1 text-xs text-gray-500">
                            جهة "من" تؤخذ تلقائياً: للنقل = الملاك، وللتكليف والتنسيب = مكان العمل الحالي.
                        </p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">
                            {{ $type === 'transfer' ? 'الجهة المنقول إليها' : ($type === 'assignment' ? 'الجهة المكلف إليها' : 'الجهة المنسب إليها') }} *
                        </label>
                        <select name="to_facility_id" class="mt-1 block w-full select2-facilities" required>
                            <option value=""></option>
                            @foreach ($facilities as $f)
                                <option value="{{ $f->id }}" @selected(old('to_facility_id') == $f->id)>{{ $f->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">رقم الأمر *</label>
                            <input type="text" name="order_number" value="{{ old('order_number') }}" required
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">تاريخ الأمر *</label>
                            <input type="date" name="order_date" value="{{ old('order_date', now()->format('Y-m-d')) }}" required
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                        </div>
                    </div>

                    @if ($type !== 'transfer')
                        <div>
                            <label class="block text-sm font-medium text-gray-700">تاريخ الانتهاء المتوقع (اختياري)</label>
                            <input type="date" name="expected_end_date" value="{{ old('expected_end_date') }}"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                            <p class="mt-1 text-xs text-gray-500">للتنبيه فقط. الإنهاء الفعلي يُسجّل يدوياً.</p>
                        </div>
                    @endif

                    <div>
                        <label class="block text-sm font-medium text-gray-700">ملاحظات</label>
                        <textarea name="notes" rows="3" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">{{ old('notes') }}</textarea>
                    </div>

                    <div class="flex justify-end gap-3">
                        <a href="{{ route('ges.movements.index') }}" class="px-4 py-2 bg-gray-300 rounded-md">إلغاء</a>
                        <button class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">حفظ الأمر</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @include('ges._select2')
</x-app-layout>
