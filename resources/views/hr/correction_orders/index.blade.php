@php
    $fmt = fn ($date) => $date ? \Carbon\Carbon::parse($date)->format('Y-m-d') : '-';
@endphp
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('أوامر التصويب') }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('success'))
                <div class="p-4 rounded bg-green-50 text-green-800">{{ session('success') }}</div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg p-6 flex flex-wrap gap-4 items-end justify-between">
                <form method="GET" class="flex gap-3 items-end">
                    <div>
                        <x-input-label for="q" :value="__('بحث بالاسم أو الرقم الوظيفي أو عدد الأمر')" />
                        <x-text-input id="q" name="q" type="text" class="block mt-1 w-72" :value="$q" />
                    </div>
                    <x-secondary-button type="submit">{{ __('بحث') }}</x-secondary-button>
                </form>
                @can('hr-correction-orders-create')
                    <a href="{{ route('hr.correction-orders.create') }}"
                       class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white rounded-md text-sm font-semibold hover:bg-indigo-700">
                        أمر تصويب جديد
                    </a>
                @endcan
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg p-6 overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-3 py-2 text-right text-gray-500">#</th>
                            <th class="px-3 py-2 text-right text-gray-500">الموظف</th>
                            <th class="px-3 py-2 text-right text-gray-500">السبب</th>
                            <th class="px-3 py-2 text-right text-gray-500">الاستحقاق المصوَّب</th>
                            <th class="px-3 py-2 text-right text-gray-500">من ← إلى</th>
                            <th class="px-3 py-2 text-right text-gray-500">الزحف</th>
                            <th class="px-3 py-2 text-right text-gray-500">العدد والتاريخ</th>
                            <th class="px-3 py-2 text-right text-gray-500">أنشأه</th>
                            <th class="px-3 py-2 text-right text-gray-500"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($orders as $order)
                            @php $anchor = $order->anchorLine(); @endphp
                            <tr>
                                <td class="px-3 py-2">{{ $order->id }}</td>
                                <td class="px-3 py-2">{{ $order->employee?->full_name }}</td>
                                <td class="px-3 py-2">{{ $order->reason_label }}</td>
                                <td class="px-3 py-2">{{ $anchor?->event_label }} {{ $anchor ? '(' . $anchor->from_label . ' ← ' . $anchor->to_label . ')' : '' }}</td>
                                <td class="px-3 py-2 whitespace-nowrap">{{ $fmt($anchor?->old_date) }} ← <span class="font-semibold">{{ $fmt($anchor?->new_date) }}</span></td>
                                <td class="px-3 py-2">{{ max(0, $order->lines->count() - 1) }} استحقاق</td>
                                <td class="px-3 py-2">
                                    @if ($order->isIssued())
                                        {{ $order->order_number }} في {{ $fmt($order->order_date) }}
                                    @else
                                        <span class="text-amber-700">غير صادر</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2 text-gray-500">{{ $order->creator?->name }}<br><span class="text-xs">{{ $order->created_at?->format('Y-m-d') }}</span></td>
                                <td class="px-3 py-2 whitespace-nowrap space-x-2 space-x-reverse">
                                    <a href="{{ route('hr.correction-orders.show', $order->id) }}" class="text-blue-600 hover:text-blue-900">عرض</a>
                                    <a href="{{ route('hr.correction-orders.print', $order->id) }}" target="_blank" class="text-gray-700 hover:text-gray-900">طباعة</a>
                                    <a href="{{ route('hr.correction-orders.excel', $order->id) }}" class="text-green-700 hover:text-green-900">Excel</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-3 py-6 text-center text-gray-500">ماكو أوامر تصويب</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                <div class="mt-4">{{ $orders->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
