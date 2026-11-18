@php
    $editing = $payroll_date->exists;
    $inputClass = 'mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500';
@endphp
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $editing ? 'تعديل الشهر المالي ' . $payroll_date->label : 'فتح شهر مالي جديد' }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">

            @include('financial.partials.flash')

            <div class="mb-6 flex flex-wrap gap-3">
                <a href="{{ route('payroll_date.index') }}"
                    class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 transition">
                    رجوع للأشهر المالية
                </a>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <form method="POST" action="{{ $editing ? route('payroll_date.update', $payroll_date->url_address) : route('payroll_date.store') }}">
                        @csrf
                        @if ($editing)
                            @method('PATCH')
                        @endif

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label for="payroll_year" class="block text-sm font-medium text-gray-700">السنة</label>
                                <input type="number" name="payroll_year" id="payroll_year" min="2000" max="2100"
                                    value="{{ old('payroll_year', $payroll_date->payroll_year) }}" class="{{ $inputClass }}">
                            </div>
                            <div>
                                <label for="payroll_month" class="block text-sm font-medium text-gray-700">الشهر</label>
                                <select name="payroll_month" id="payroll_month" class="{{ $inputClass }}">
                                    @for ($i = 1; $i <= 12; $i++)
                                        <option value="{{ $i }}" @selected((int) old('payroll_month', $payroll_date->payroll_month) === $i)>{{ $i }}</option>
                                    @endfor
                                </select>
                            </div>
                            <div>
                                <label for="status" class="block text-sm font-medium text-gray-700">الحالة</label>
                                <select name="status" id="status" class="{{ $inputClass }}">
                                    @foreach (\App\Models\Financial\Payroll_Date::STATUSES as $key => $label)
                                        <option value="{{ $key }}" @selected(old('status', $payroll_date->status) === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="mt-6 flex justify-end">
                            <button type="submit"
                                class="inline-flex items-center px-6 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-sm text-white hover:bg-blue-700 transition">
                                حفظ
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
