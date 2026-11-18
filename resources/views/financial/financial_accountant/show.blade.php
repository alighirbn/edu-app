<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">المحاسب {{ $financial_accountant->name }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @include('financial.partials.flash')

            <div class="mb-6 flex flex-wrap gap-3">
                <a href="{{ route('financial_accountant.index') }}"
                    class="inline-flex items-center px-4 py-2 bg-gray-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 transition">
                    رجوع للمحاسبين
                </a>
                @can('financial_accountant-update')
                    <a href="{{ route('financial_accountant.edit', $financial_accountant->url_address) }}"
                        class="inline-flex items-center px-4 py-2 bg-yellow-500 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-yellow-600 transition">
                        تعديل
                    </a>
                @endcan
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
                        <div><div class="text-xs text-gray-500">المستخدم</div><div class="font-medium">{{ $financial_accountant->get_user->name ?? '—' }}</div></div>
                        <div><div class="text-xs text-gray-500">القسم</div><div class="font-medium">{{ $financial_accountant->get_department->department ?? '—' }}</div></div>
                        <div><div class="text-xs text-gray-500">الحالة</div><div class="font-medium">{{ \App\Models\Financial\Financial_Accountant::STATUSES[$financial_accountant->status] ?? $financial_accountant->status }}</div></div>
                        <div><div class="text-xs text-gray-500">عدد الموظفين</div><div class="font-medium">{{ number_format($employeeCounts->sum()) }}</div></div>
                    </div>
                    <div class="mt-4 text-xs text-gray-500 flex flex-wrap gap-6">
                        @if ($financial_accountant->get_user_create)
                            <span>أُضيف بواسطة {{ $financial_accountant->get_user_create->name }} — {{ $financial_accountant->created_at }}</span>
                        @endif
                        @if ($financial_accountant->get_user_update)
                            <span>آخر تعديل {{ $financial_accountant->get_user_update->name }} — {{ $financial_accountant->updated_at }}</span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-semibold mb-4 border-b pb-2">الجهات ({{ $facilitys->count() }})</h3>
                    @if ($facilitys->isNotEmpty())
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الجهة</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">النوع</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الجهة الأم</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">موظفون يستلمون منها</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach ($facilitys as $facility)
                                        <tr class="hover:bg-gray-50 transition">
                                            <td class="px-6 py-3 text-sm text-gray-900">{{ $facility->name }}</td>
                                            <td class="px-6 py-3 text-sm text-gray-500">{{ $facility->get_facility_type_id->facility_types ?? '' }}</td>
                                            <td class="px-6 py-3 text-sm text-gray-500">{{ $facility->get_facility_parent_id->name ?? '' }}</td>
                                            <td class="px-6 py-3 text-sm">{{ number_format($employeeCounts[$facility->id] ?? 0) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-8 text-gray-500">لا توجد جهات مربوطة.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
