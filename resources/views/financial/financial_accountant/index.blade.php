<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">المحاسبون</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @include('financial.partials.flash')

            <div class="mb-6 flex flex-wrap gap-3">
                <x-financial-dashboard-button />
                @can('financial_accountant-create')
                    <a href="{{ route('financial_accountant.create') }}"
                        class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 transition">
                        <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                        </svg>
                        إضافة محاسب
                    </a>
                @endcan
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <form method="GET" class="flex gap-4 items-end">
                        <div class="flex-1">
                            <label for="search" class="block text-sm font-medium text-gray-700">بحث بالاسم</label>
                            <input type="text" name="search" id="search" value="{{ request('search') }}"
                                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500">
                        </div>
                        <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">بحث</button>
                    </form>
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    @if ($accountants->count() > 0)
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">المحاسب</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">المستخدم</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">القسم</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">عدد الجهات</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الحالة</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    @foreach ($accountants as $accountant)
                                        <tr class="hover:bg-gray-50 transition">
                                            <td class="px-6 py-4 text-sm font-medium text-gray-900">{{ $accountant->name }}</td>
                                            <td class="px-6 py-4 text-sm text-gray-700">{{ $accountant->get_user->name ?? '—' }}</td>
                                            <td class="px-6 py-4 text-sm text-gray-700">{{ $accountant->get_department->department ?? '—' }}</td>
                                            <td class="px-6 py-4 text-sm">{{ number_format($accountant->get_facility_count) }}</td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $accountant->status === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                                    {{ \App\Models\Financial\Financial_Accountant::STATUSES[$accountant->status] ?? $accountant->status }}
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                                <div class="flex items-center gap-3">
                                                    @can('financial_accountant-show')
                                                        <a href="{{ route('financial_accountant.show', $accountant->url_address) }}" class="text-blue-600 hover:text-blue-900">عرض</a>
                                                    @endcan
                                                    @can('financial_accountant-update')
                                                        <a href="{{ route('financial_accountant.edit', $accountant->url_address) }}" class="text-yellow-600 hover:text-yellow-900">تعديل</a>
                                                    @endcan
                                                    @can('financial_accountant-delete')
                                                        <form method="POST" action="{{ route('financial_accountant.destroy', $accountant->url_address) }}"
                                                            onsubmit="return confirm('حذف المحاسب {{ $accountant->name }} وتحرير جهاته؟');">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="text-red-600 hover:text-red-900">حذف</button>
                                                        </form>
                                                    @endcan
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-4">{{ $accountants->links() }}</div>
                    @else
                        <div class="text-center py-12 text-gray-500">لا يوجد محاسبون.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
