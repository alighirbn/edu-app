<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            عقوبات الموظف - {{ $employee->full_name }}
        </h2>
    </x-slot>
    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="grid grid-cols-3 gap-4 mb-6">
                <div class="bg-white p-6 rounded-lg shadow">
                    <h3 class="text-gray-500 text-sm">إجمالي العقوبات</h3>
                    <p class="text-3xl font-bold text-red-600">{{ $statistics['total'] }}</p>
                </div>
                <div class="bg-white p-6 rounded-lg shadow">
                    <h3 class="text-gray-500 text-sm">العقوبات النافذة</h3>
                    <p class="text-3xl font-bold text-orange-600">{{ $statistics['active'] }}</p>
                </div>
                <div class="bg-white p-6 rounded-lg shadow">
                    <h3 class="text-gray-500 text-sm">إجمالي أشهر التأخير</h3>
                    <p class="text-3xl font-bold text-purple-600">{{ $statistics['total_delay_months'] }}</p>
                </div>
            </div>
            @if($penalties->count() > 0)
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <table class="min-w-full">
                            <thead>
                                <tr>
                                    <th>نوع العقوبة</th>
                                    <th>التاريخ</th>
                                    <th>أشهر التأخير</th>
                                    <th>الحالة</th>
                                    <th>الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($penalties as $penalty)
                                <tr>
                                    <td>{{ $penalty->penaltyType->name }}</td>
                                    <td>{{ $penalty->penalty_date }}</td>
                                    <td>{{ $penalty->delay_months }}</td>
                                    <td>
                                        @if($penalty->is_cancelled)
                                            <span class="px-2 py-1 bg-gray-100 text-gray-800 rounded">ملغاة</span>
                                        @elseif($penalty->isActive())
                                            <span class="px-2 py-1 bg-red-100 text-red-800 rounded">نافذة</span>
                                        @else
                                            <span class="px-2 py-1 bg-yellow-100 text-yellow-800 rounded">منتهية</span>
                                        @endif
                                    </td>
                                    <td>
                                        <a href="{{ route('hr.penalties.show', $penalty->id) }}" class="text-blue-600">عرض</a>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @else
                <div class="bg-white p-8 text-center rounded-lg shadow">
                    <p class="text-gray-500">لا توجد عقوبات لهذا الموظف</p>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>