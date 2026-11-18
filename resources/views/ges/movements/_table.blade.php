@php
    $statusColors = [
        'issued' => 'bg-yellow-100 text-yellow-800',
        'released' => 'bg-orange-100 text-orange-800',
        'commenced' => 'bg-green-100 text-green-800',
        'ended' => 'bg-gray-100 text-gray-700',
        'cancelled' => 'bg-red-100 text-red-700',
    ];
@endphp
<div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200 text-sm">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-3 py-2 text-right">النوع</th>
                <th class="px-3 py-2 text-right">الموظف</th>
                <th class="px-3 py-2 text-right">من</th>
                <th class="px-3 py-2 text-right">إلى</th>
                <th class="px-3 py-2 text-right">رقم وتاريخ الأمر</th>
                <th class="px-3 py-2 text-right">الانفكاك</th>
                <th class="px-3 py-2 text-right">المباشرة</th>
                <th class="px-3 py-2 text-right">الحالة</th>
                <th class="px-3 py-2"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse ($movements as $m)
                <tr class="hover:bg-gray-50">
                    <td class="px-3 py-2 font-semibold">{{ $m->type_label }}</td>
                    <td class="px-3 py-2">
                        {{ $m->employee?->full_name }}
                        <div class="text-xs text-gray-500">{{ $m->employee?->job_number }}</div>
                    </td>
                    <td class="px-3 py-2">{{ $m->fromFacility?->name ?? '—' }}</td>
                    <td class="px-3 py-2">{{ $m->toFacility?->name }}</td>
                    <td class="px-3 py-2">{{ $m->order_number }}<div class="text-xs text-gray-500">{{ $m->order_date?->format('Y-m-d') }}</div></td>
                    <td class="px-3 py-2">{{ $m->release_date?->format('Y-m-d') ?? '—' }}</td>
                    <td class="px-3 py-2">
                        {{ $m->commencement_date?->format('Y-m-d') ?? '—' }}
                        @if ($m->end_date)
                            <div class="text-xs text-gray-500">انتهى {{ $m->end_date->format('Y-m-d') }}</div>
                        @elseif ($m->status === 'commenced' && $m->expected_end_date)
                            <div class="text-xs {{ $m->expected_end_date->isPast() ? 'text-red-600 font-semibold' : 'text-gray-500' }}">
                                ينتهي {{ $m->expected_end_date->format('Y-m-d') }}
                            </div>
                        @endif
                    </td>
                    <td class="px-3 py-2">
                        <span class="px-2 py-1 rounded-full text-xs {{ $statusColors[$m->status] ?? '' }}">{{ $m->status_label }}</span>
                    </td>
                    <td class="px-3 py-2">
                        @can('ges-movements-show')
                            <a href="{{ route('ges.movements.show', $m->id) }}" class="text-blue-600 hover:underline">فتح</a>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="px-3 py-6 text-center text-gray-500">لا توجد أوامر</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
