<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            ملاك جهة @if ($facility) — {{ $facility->name }} @endif
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @include('ges._nav')

            <div class="bg-white shadow-sm sm:rounded-lg p-6 mb-6">
                <form method="GET" class="flex gap-3 items-end">
                    <div class="flex-1">
                        <label class="block text-sm font-medium text-gray-700">الجهة</label>
                        <select name="facility_id" class="mt-1 block w-full select2-facilities" onchange="this.form.submit()">
                            <option value=""></option>
                            @foreach ($facilities as $f)
                                <option value="{{ $f->id }}" @selected($facility?->id == $f->id)>{{ $f->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button class="px-4 py-2 bg-blue-600 text-white rounded-md">عرض</button>
                </form>
            </div>

            @if ($staff)
                {{-- الإدارة --}}
                <div class="bg-white shadow-sm sm:rounded-lg p-6 mb-6">
                    <h3 class="font-semibold mb-3">الإدارة</h3>
                    @forelse ($staff['positions'] as $p)
                        <p class="text-sm mb-1">
                            <span class="inline-block w-32 font-semibold">{{ $p->position_label }}</span>
                            {{ $p->employee?->full_name }}
                            <span class="text-gray-500">— منذ {{ $p->commencement_date?->format('Y-m-d') }} (أمر {{ $p->order_number }})</span>
                        </p>
                    @empty
                        <p class="text-sm text-gray-500">لا يوجد مدير أو معاون نافذ.</p>
                    @endforelse
                </div>

                @php
                    $sections = [
                        ['own_working', 'ملاك الجهة العاملون فيها', 'border-green-500'],
                        ['assigned_in', 'مكلفون إلى الجهة (ملاكهم في جهة أخرى)', 'border-blue-500'],
                        ['placed_in', 'منسبون إلى الجهة (ملاكهم في جهة أخرى)', 'border-indigo-500'],
                        ['own_outside', 'من ملاك الجهة ويعملون خارجها (تكليف/تنسيب)', 'border-yellow-500'],
                    ];
                @endphp

                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
                    @foreach ($sections as [$key, $label, $color])
                        <a href="#{{ $key }}" class="bg-white shadow-sm rounded-lg p-4 border-r-4 {{ $color }}">
                            <div class="text-3xl font-bold">{{ $staff[$key]->count() }}</div>
                            <div class="text-sm text-gray-600">{{ $label }}</div>
                        </a>
                    @endforeach
                </div>

                @foreach ($sections as [$key, $label])
                    <div id="{{ $key }}" class="bg-white shadow-sm sm:rounded-lg p-6 mb-6">
                        <h3 class="font-semibold mb-3">{{ $label }} ({{ $staff[$key]->count() }})</h3>
                        @if ($staff[$key]->isEmpty())
                            <p class="text-sm text-gray-500">لا أحد.</p>
                        @else
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200 text-sm">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-3 py-2 text-right">#</th>
                                            <th class="px-3 py-2 text-right">الاسم</th>
                                            <th class="px-3 py-2 text-right">الرقم الوظيفي</th>
                                            <th class="px-3 py-2 text-right">العنوان الوظيفي</th>
                                            <th class="px-3 py-2 text-right">الدرجة</th>
                                            <th class="px-3 py-2 text-right">الملاك</th>
                                            <th class="px-3 py-2 text-right">التكليف</th>
                                            <th class="px-3 py-2 text-right">التنسيب</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100">
                                        @foreach ($staff[$key] as $i => $e)
                                            <tr>
                                                <td class="px-3 py-2">{{ $i + 1 }}</td>
                                                <td class="px-3 py-2">{{ $e->full_name }}</td>
                                                <td class="px-3 py-2">{{ $e->job_number }}</td>
                                                <td class="px-3 py-2">{{ $e->get_job_title?->job_title }}</td>
                                                <td class="px-3 py-2">{{ $e->get_job_grade?->job_grade }}</td>
                                                <td class="px-3 py-2">{{ $e->facility?->name ?? '—' }}</td>
                                                <td class="px-3 py-2">{{ $e->assignmentFacility?->name ?? '—' }}</td>
                                                <td class="px-3 py-2">{{ $e->placementFacility?->name ?? '—' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                @endforeach

                @if ($staff['incoming']->isNotEmpty())
                    <div class="bg-white shadow-sm sm:rounded-lg p-6">
                        <h3 class="font-semibold mb-3">أوامر قادمة للجهة لم تكتمل مباشرتها</h3>
                        @include('ges.movements._table', ['movements' => $staff['incoming']])
                    </div>
                @endif
            @endif
        </div>
    </div>

    @include('ges._select2')
</x-app-layout>
