<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">سجل ترفيعات - {{ $employee->full_name }}</h2></x-slot>
    <div class="py-12"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8"><div class="bg-white overflow-hidden shadow-sm sm:rounded-lg"><div class="p-6">
    @if($history->count() > 0)
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-right">التاريخ</th>
                    <th class="px-6 py-3 text-right">من درجة</th>
                    <th class="px-6 py-3 text-right">إلى درجة</th>
                    <th class="px-6 py-3 text-right">النوع</th>
                    <th class="px-6 py-3 text-right">رقم الأمر</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @foreach($history as $record)
                <tr>
                    <td class="px-6 py-4">{{ $record->promotion_date }}</td>
                    <td class="px-6 py-4">{{ $record->from_grade }}</td>
                    <td class="px-6 py-4">{{ $record->to_grade }}</td>
                    <td class="px-6 py-4">
                        @if($record->type == 'regular') عادي
                        @elseif($record->type == 'academic') أكاديمي
                        @else استثنائي
                        @endif
                    </td>
                    <td class="px-6 py-4">{{ $record->order_number }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        <div class="mt-4">{{ $history->links() }}</div>
    @else
        <p class="text-center text-gray-500 py-8">لا يوجد سجل ترفيعات</p>
    @endif
    </div></div></div></div>
</x-app-layout>