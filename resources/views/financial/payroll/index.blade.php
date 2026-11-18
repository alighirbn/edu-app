<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">الرواتب المحفوظة</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @include('financial.partials.flash')

            <div class="mb-6 flex flex-wrap gap-3">
                <x-financial-dashboard-button />
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                        <div>
                            <label for="month_id" class="block text-sm font-medium text-gray-700">الشهر المالي</label>
                            <select name="month_id" id="month_id" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                                @foreach ($months as $m)
                                    <option value="{{ $m->id }}" @selected($month && $month->id === $m->id)>{{ $m->label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="md:col-span-2">
                            <label for="search" class="block text-sm font-medium text-gray-700">بحث</label>
                            <input type="text" name="search" id="search" value="{{ request('search') }}" placeholder="الاسم أو الرقم الوظيفي"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <div class="flex items-end">
                            <button type="submit" class="w-full px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">بحث</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    @if ($payrolls->count() > 0)
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الموظف</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الجهة</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الاسمي</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الراتب الكلي</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الاستقطاعات</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الصافي</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach ($payrolls as $payroll)
                                        <tr class="hover:bg-gray-50 transition">
                                            <td class="px-6 py-4 text-sm">
                                                <div class="font-medium text-gray-900">{{ $payroll->get_employee->full_name ?? '' }}</div>
                                                <div class="text-gray-500">{{ $payroll->get_employee->job_number ?? '' }}</div>
                                            </td>
                                            <td class="px-6 py-4 text-sm text-gray-700">{{ $payroll->get_facility->name ?? '' }}</td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm">{{ number_format($payroll->nominal_salary_amount) }}</td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-green-700">{{ number_format($payroll->gross_amount) }}</td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-red-700">{{ number_format($payroll->deductions_total) }}</td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-blue-700">{{ number_format($payroll->total_salary_amount) }}</td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                                @can('payroll-show')
                                                    <a href="{{ route('payroll.show', $payroll->url_address) }}" class="text-blue-600 hover:text-blue-900">عرض</a>
                                                @endcan
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-4">{{ $payrolls->links() }}</div>
                    @else
                        <div class="text-center py-12 text-gray-500">لا توجد رواتب لهذا الشهر.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
