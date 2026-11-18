<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $position === 'manager' ? 'تكليف بالإدارة' : 'تكليف معاون' }}
        </h2>
    </x-slot>

    @php $input = 'mt-1 block w-full border-gray-300 rounded-md shadow-sm'; @endphp

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            @include('ges._nav')

            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <div class="mb-6 p-4 bg-blue-50 border-r-4 border-blue-400 rounded text-sm text-blue-800">
                    الأمر يُحفظ صادراً، ويصير نافذاً عند تسجيل <strong>المباشرة</strong>.
                    @if ($position === 'manager')
                        لكل جهة مدير نافذ واحد: مباشرة المدير الجديد تنهي تكليف المدير السابق تلقائياً.
                    @endif
                </div>

                <form method="POST" action="{{ route('ges.positions.store') }}" class="space-y-4">
                    @csrf

                    <div>
                        <label class="block text-sm font-medium text-gray-700">التكليف *</label>
                        <div class="mt-1 flex gap-4">
                            @foreach (\App\Models\Ges\EmployeePositionAssignment::POSITIONS as $key => $label)
                                <label class="inline-flex items-center gap-1">
                                    <input type="radio" name="position" value="{{ $key }}" @checked(old('position', $position) === $key)
                                        onchange="document.getElementById('assistant-title').classList.toggle('hidden', this.value !== 'assistant')">
                                    {{ $label }}
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div id="assistant-title" class="{{ old('position', $position) === 'assistant' ? '' : 'hidden' }}">
                        <label class="block text-sm font-medium text-gray-700">صفة المعاون (اختياري)</label>
                        <input type="text" name="assistant_title" list="assistant-titles" value="{{ old('assistant_title') }}"
                            class="{{ $input }}" placeholder="مثال: معاون إداري">
                        <datalist id="assistant-titles">
                            <option value="معاون إداري">
                            <option value="معاون فني">
                            <option value="معاون مدير">
                        </datalist>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">الموظف *</label>
                        <select name="employee_id" class="mt-1 block w-full select2-employees" required>
                            @if ($employee)
                                <option value="{{ $employee->id }}" selected>{{ $employee->full_name }} ({{ $employee->job_number }})</option>
                            @endif
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">الجهة (المدرسة أو التشكيل) *</label>
                        <select name="facility_id" class="mt-1 block w-full select2-facilities" required>
                            <option value=""></option>
                            @foreach ($facilities as $f)
                                <option value="{{ $f->id }}" @selected(old('facility_id') == $f->id)>{{ $f->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">رقم الأمر *</label>
                            <input type="text" name="order_number" value="{{ old('order_number') }}" required class="{{ $input }}">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">تاريخ الأمر *</label>
                            <input type="date" name="order_date" value="{{ old('order_date', now()->format('Y-m-d')) }}" required class="{{ $input }}">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">ملاحظات</label>
                        <textarea name="notes" rows="3" class="{{ $input }}">{{ old('notes') }}</textarea>
                    </div>

                    <div class="flex justify-end gap-3">
                        <a href="{{ route('ges.positions.index') }}" class="px-4 py-2 bg-gray-300 rounded-md">إلغاء</a>
                        <button class="px-4 py-2 bg-indigo-600 text-white rounded-md hover:bg-indigo-700">حفظ الأمر</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @include('ges._select2')
</x-app-layout>
