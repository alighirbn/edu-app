<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800">سجل تحديثات الشهادات - {{ $employee->full_name }}</h2></x-slot>
    <div class="py-12"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8"><div class="bg-white overflow-hidden shadow-sm sm:rounded-lg"><div class="p-6">
    @if($history->count() > 0)
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-right">التاريخ</th>
                    <th class="px-6 py-3 text-right">الشهادة القديمة</th>
                    <th class="px-6 py-3 text-right">الشهادة الجديدة</th>
                    <th class="px-6 py-3 text-right">تم التسكين؟</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @foreach($history as $record)
                <tr>
                    <td class="px-6 py-4">{{ $record->created_at }}</td>
                    <td class="px-6 py-4">{{ $record->old_academic_achievement }}</td>
                    <td class="px-6 py-4">{{ $record->new_academic_achievement }}</td>
                    <td class="px-6 py-4">{{ $record->was_placed ? 'نعم' : 'لا' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p class="text-center text-gray-500 py-8">لا يوجد سجل تحديثات</p>
    @endif
    </div></div></div></div>
</x-app-layout>