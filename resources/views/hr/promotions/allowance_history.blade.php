<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">سجل علاوات - {{ $employee->full_name }}</h2></x-slot>
    <div class="py-12"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8"><div class="bg-white overflow-hidden shadow-sm sm:rounded-lg"><div class="p-6">
    @if($history->count() > 0)
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-right">التاريخ</th>
                    <th class="px-6 py-3 text-right">من مرحلة</th>
                    <th class="px-6 py-3 text-right">إلى مرحلة</th>
                    <th class="px-6 py-3 text-right">الراتب القديم</th>
                    <th class="px-6 py-3 text-right">الراتب الجديد</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @foreach($history as $record)
                <tr>
                    <td class="px-6 py-4">{{ $record->allowance_date }}</td>
                    <td class="px-6 py-4">{{ $record->from_stage }}</td>
                    <td class="px-6 py-4">{{ $record->to_stage }}</td>
                    <td class="px-6 py-4">{{ number_format($record->old_salary) }}</td>
                    <td class="px-6 py-4">{{ number_format($record->new_salary) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        <div class="mt-4">{{ $history->links() }}</div>
    @else
        <p class="text-center text-gray-500 py-8">لا يوجد سجل علاوات</p>
    @endif
    </div></div></div></div>
</x-app-layout>