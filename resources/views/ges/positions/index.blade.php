<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">تكليف الإدارة والمعاونين</h2>
    </x-slot>

    @php
        $statusColors = [
            'issued' => 'bg-yellow-100 text-yellow-800',
            'active' => 'bg-green-100 text-green-800',
            'ended' => 'bg-gray-100 text-gray-700',
            'cancelled' => 'bg-red-100 text-red-700',
        ];
        $input = 'border-gray-300 rounded-md shadow-sm text-sm';
    @endphp

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @include('ges._nav')

            <div class="bg-white shadow-sm sm:rounded-lg p-6 mb-6">
                <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">التكليف</label>
                        <select name="position" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                            <option value="">الكل</option>
                            @foreach (\App\Models\Ges\EmployeePositionAssignment::POSITIONS as $key => $label)
                                <option value="{{ $key }}" @selected(request('position') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">الحالة</label>
                        <select name="status" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                            <option value="">الكل</option>
                            @foreach (\App\Models\Ges\EmployeePositionAssignment::STATUSES as $key => $label)
                                <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">الجهة</label>
                        <select name="facility_id" class="mt-1 block w-full select2-facilities">
                            <option value=""></option>
                            @foreach ($facilities as $f)
                                <option value="{{ $f->id }}" @selected(request('facility_id') == $f->id)>{{ $f->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-end gap-2">
                        <button class="flex-1 px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">بحث</button>
                        <a href="{{ route('ges.positions.index') }}" class="px-4 py-2 bg-gray-200 rounded-md">مسح</a>
                    </div>
                </form>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                @can('ges-positions-create')
                    <div class="mb-4 flex gap-2">
                        <a href="{{ route('ges.positions.create', ['position' => 'manager']) }}"
                            class="px-4 py-2 bg-indigo-600 text-white rounded-md text-sm hover:bg-indigo-700">+ تكليف بالإدارة</a>
                        <a href="{{ route('ges.positions.create', ['position' => 'assistant']) }}"
                            class="px-4 py-2 bg-indigo-500 text-white rounded-md text-sm hover:bg-indigo-600">+ تكليف معاون</a>
                    </div>
                @endcan

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-3 py-2 text-right">الموظف</th>
                                <th class="px-3 py-2 text-right">التكليف</th>
                                <th class="px-3 py-2 text-right">الجهة</th>
                                <th class="px-3 py-2 text-right">رقم وتاريخ الأمر</th>
                                <th class="px-3 py-2 text-right">المباشرة</th>
                                <th class="px-3 py-2 text-right">الانتهاء</th>
                                <th class="px-3 py-2 text-right">الحالة</th>
                                <th class="px-3 py-2 text-right">إجراء</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($positions as $p)
                                <tr class="align-top">
                                    <td class="px-3 py-2">{{ $p->employee?->full_name }}
                                        <div class="text-xs text-gray-500">{{ $p->employee?->job_number }}</div>
                                    </td>
                                    <td class="px-3 py-2 font-semibold">{{ $p->position_label }}</td>
                                    <td class="px-3 py-2">{{ $p->facility?->name }}</td>
                                    <td class="px-3 py-2">{{ $p->order_number }}<div class="text-xs text-gray-500">{{ $p->order_date?->format('Y-m-d') }}</div></td>
                                    <td class="px-3 py-2">{{ $p->commencement_date?->format('Y-m-d') ?? '—' }}</td>
                                    <td class="px-3 py-2">{{ $p->end_date?->format('Y-m-d') ?? '—' }}
                                        @if ($p->end_reason)<div class="text-xs text-gray-500">{{ $p->end_reason }}</div>@endif
                                    </td>
                                    <td class="px-3 py-2"><span class="px-2 py-1 rounded-full text-xs {{ $statusColors[$p->status] ?? '' }}">{{ $p->status_label }}</span></td>
                                    <td class="px-3 py-2">
                                        @if ($p->status === 'issued')
                                            @can('ges-positions-commence')
                                                <form method="POST" action="{{ route('ges.positions.commence', $p->id) }}" class="flex gap-1 mb-1">
                                                    @csrf
                                                    <input type="date" name="commencement_date" required value="{{ now()->format('Y-m-d') }}" class="{{ $input }}">
                                                    <button class="px-2 py-1 bg-green-600 text-white rounded text-xs">مباشرة</button>
                                                </form>
                                            @endcan
                                            @can('ges-positions-cancel')
                                                <form method="POST" action="{{ route('ges.positions.cancel', $p->id) }}" class="flex gap-1"
                                                    onsubmit="return confirm('إلغاء الأمر؟')">
                                                    @csrf
                                                    <input type="text" name="reason" required placeholder="سبب الإلغاء" class="{{ $input }}">
                                                    <button class="px-2 py-1 bg-red-600 text-white rounded text-xs">إلغاء</button>
                                                </form>
                                            @endcan
                                        @elseif ($p->status === 'active')
                                            @can('ges-positions-end')
                                                <form method="POST" action="{{ route('ges.positions.end', $p->id) }}" class="flex flex-wrap gap-1"
                                                    onsubmit="return confirm('إنهاء التكليف؟')">
                                                    @csrf
                                                    <input type="date" name="end_date" required value="{{ now()->format('Y-m-d') }}" class="{{ $input }}">
                                                    <input type="text" name="end_order_number" placeholder="رقم الأمر" class="{{ $input }} w-24">
                                                    <input type="text" name="end_reason" placeholder="السبب" class="{{ $input }} w-28">
                                                    <button class="px-2 py-1 bg-gray-700 text-white rounded text-xs">إنهاء</button>
                                                </form>
                                            @endcan
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="px-3 py-6 text-center text-gray-500">لا توجد تكليفات</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $positions->links() }}</div>
            </div>
        </div>
    </div>

    @include('ges._select2')
</x-app-layout>
