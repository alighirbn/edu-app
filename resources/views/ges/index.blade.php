<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">التعليم العام والملاك</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @include('ges._nav')

            {{-- الأوامر الجديدة --}}
            <div class="grid grid-cols-2 md:grid-cols-5 gap-3 mb-6">
                @can('ges-movements-create')
                    @foreach (\App\Models\Ges\EmployeeMovement::TYPES as $key => $label)
                        <a href="{{ route('ges.movements.create', ['type' => $key]) }}"
                            class="p-4 bg-blue-600 text-white rounded-lg text-center font-semibold hover:bg-blue-700">
                            + أمر {{ $label }}
                        </a>
                    @endforeach
                @endcan
                @can('ges-positions-create')
                    <a href="{{ route('ges.positions.create', ['position' => 'manager']) }}"
                        class="p-4 bg-indigo-600 text-white rounded-lg text-center font-semibold hover:bg-indigo-700">
                        + تكليف بالإدارة
                    </a>
                    <a href="{{ route('ges.positions.create', ['position' => 'assistant']) }}"
                        class="p-4 bg-indigo-500 text-white rounded-lg text-center font-semibold hover:bg-indigo-600">
                        + تكليف معاون
                    </a>
                @endcan
            </div>

            {{-- المتابعة --}}
            @php
                $cards = [
                    ['بانتظار الانفكاك', $counts['pending_release'], route('ges.movements.index', ['status' => 'issued']), 'yellow'],
                    ['منفك - بانتظار المباشرة', $counts['pending_commencement'], route('ges.movements.index', ['status' => 'released']), 'orange'],
                    ['تكليف نافذ', $counts['active_assignments'], route('ges.movements.index', ['type' => 'assignment', 'status' => 'commenced']), 'green'],
                    ['تنسيب نافذ', $counts['active_placements'], route('ges.movements.index', ['type' => 'placement', 'status' => 'commenced']), 'green'],
                    ['تجاوز تاريخ الانتهاء المتوقع', $counts['overdue'], route('ges.movements.index', ['overdue' => 1]), 'red'],
                    ['مدراء نافذون', $counts['managers'], route('ges.positions.index', ['position' => 'manager', 'status' => 'active']), 'indigo'],
                    ['معاونون نافذون', $counts['assistants'], route('ges.positions.index', ['position' => 'assistant', 'status' => 'active']), 'indigo'],
                    ['تكليف إدارة بانتظار المباشرة', $counts['positions_pending'], route('ges.positions.index', ['status' => 'issued']), 'yellow'],
                ];
                $colors = [
                    'yellow' => 'border-yellow-400 text-yellow-700',
                    'orange' => 'border-orange-400 text-orange-700',
                    'green' => 'border-green-500 text-green-700',
                    'red' => 'border-red-500 text-red-700',
                    'indigo' => 'border-indigo-500 text-indigo-700',
                ];
            @endphp
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
                @foreach ($cards as [$label, $count, $url, $color])
                    <a href="{{ $url }}" class="bg-white shadow-sm rounded-lg p-4 border-r-4 {{ $colors[$color] }} hover:shadow-md">
                        <div class="text-3xl font-bold">{{ $count }}</div>
                        <div class="text-sm text-gray-600 mt-1">{{ $label }}</div>
                    </a>
                @endforeach
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-semibold mb-4">آخر الأوامر</h3>
                @include('ges.movements._table', ['movements' => $latest])
            </div>
        </div>
    </div>
</x-app-layout>
