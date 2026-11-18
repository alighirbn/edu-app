<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">قيم المخصصات والاستقطاعات</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @include('financial.partials.flash')

            <div class="mb-6 flex flex-wrap gap-3">
                <x-financial-dashboard-button />
                @if (Route::has('hr.salary-scale.index'))
                    @can('hr-dashboard')
                        <a href="{{ route('hr.salary-scale.index') }}"
                            class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 transition">
                            السلّم الراتبي (الموارد البشرية)
                        </a>
                    @endcan
                @endif
            </div>

            <div class="bg-blue-50 border-l-4 border-blue-500 p-4 mb-6 rounded-lg text-sm text-gray-700">
                هذه القيم تُستعمل بحساب الرواتب: "نسبة" تُضرب بالراتب الاسمي، و"مبلغ" يُضاف كما هو. التعديل من محرّر الجداول.
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                @foreach ($tables as $table)
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg {{ count($table['columns']) > 1 ? 'lg:col-span-2' : '' }}">
                        <div class="p-6">
                            <div class="flex items-center justify-between mb-4 border-b pb-2">
                                <h3 class="text-lg font-semibold">{{ $table['title'] }}</h3>
                                @can('tables-edit')
                                    <form action="{{ route('tables.view') }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="table_name" value="{{ $table['table'] }}">
                                        <button type="submit" class="text-sm text-yellow-600 hover:text-yellow-900">تعديل</button>
                                    </form>
                                @endcan
                            </div>
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الاسم</th>
                                            @foreach ($table['columns'] as [, , $heading])
                                                <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">{{ $heading }}</th>
                                            @endforeach
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white divide-y divide-gray-200">
                                        @foreach ($table['rows'] as $row)
                                            <tr class="hover:bg-gray-50 transition">
                                                <td class="px-4 py-2 text-sm text-gray-900">{{ $row->{$table['label']} }}</td>
                                                @foreach ($table['columns'] as [$amountColumn, $typeColumn])
                                                    @php
                                                        $amount = (float) $row->{$amountColumn};
                                                        $isPercent = (int) $row->{$typeColumn} === \App\Models\Financial\Payroll::AMOUNT_TYPE_PERCENT;
                                                    @endphp
                                                    <td class="px-4 py-2 text-sm {{ $amount ? 'text-gray-900' : 'text-gray-400' }}">
                                                        @if ($isPercent)
                                                            {{ rtrim(rtrim(number_format($amount * 100, 2), '0'), '.') }}%
                                                            <span class="text-xs text-gray-400">من الاسمي</span>
                                                        @else
                                                            {{ number_format($amount) }}
                                                        @endif
                                                    </td>
                                                @endforeach
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-app-layout>
