<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">الأشهر المالية</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @include('financial.partials.flash')

            <div class="mb-6 flex flex-wrap gap-3">
                <x-financial-dashboard-button />
                @can('payroll_date-create')
                    <a href="{{ route('payroll_date.create') }}"
                        class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 transition">
                        <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                        </svg>
                        فتح شهر جديد
                    </a>
                @endcan
            </div>

            <div class="bg-blue-50 border-l-4 border-blue-500 p-4 mb-6 rounded-lg text-sm text-gray-700">
                الشهر الحالي للرواتب هو أحدث سنة/شهر. الرواتب تُضاف وتُعدَّل فقط على الشهر الحالي وهو "مفتوح"؛ أغلقه بعد اكتمال الرواتب.
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    @if ($months->count() > 0)
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الشهر</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الحالة</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">عدد الرواتب</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">أضيف بواسطة</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach ($months as $m)
                                        <tr class="hover:bg-gray-50 transition">
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                                {{ $m->label }}
                                                @if ($current && $current->id === $m->id)
                                                    <span class="mr-2 px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">الحالي</span>
                                                @endif
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $m->isActive() ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                                    {{ \App\Models\Financial\Payroll_Date::STATUSES[$m->status] ?? $m->status }}
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm">{{ number_format($m->payrolls_count) }}</td>
                                            <td class="px-6 py-4 text-sm text-gray-500">{{ $m->get_user_create->name ?? '—' }}</td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                                <div class="flex items-center gap-3">
                                                    @can('payroll_date-update')
                                                        <a href="{{ route('payroll_date.edit', $m->url_address) }}" class="text-yellow-600 hover:text-yellow-900">تعديل</a>
                                                    @endcan
                                                    @can('payroll_date-delete')
                                                        @if ($m->payrolls_count === 0)
                                                            <form method="POST" action="{{ route('payroll_date.destroy', $m->url_address) }}" onsubmit="return confirm('حذف الشهر {{ $m->label }}؟');">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit" class="text-red-600 hover:text-red-900">حذف</button>
                                                            </form>
                                                        @endif
                                                    @endcan
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-4">{{ $months->links() }}</div>
                    @else
                        <div class="text-center py-12 text-gray-500">لا توجد أشهر مالية بعد.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
