<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">أوامر النقل والتكليف والتنسيب</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @include('ges._nav')

            <div class="bg-white shadow-sm sm:rounded-lg p-6 mb-6">
                <form method="GET" class="grid grid-cols-1 md:grid-cols-5 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">بحث</label>
                        <input type="text" name="q" value="{{ request('q') }}" placeholder="اسم، رقم وظيفي، رقم أمر"
                            class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">النوع</label>
                        <select name="type" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                            <option value="">الكل</option>
                            @foreach (\App\Models\Ges\EmployeeMovement::TYPES as $key => $label)
                                <option value="{{ $key }}" @selected(request('type') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">الحالة</label>
                        <select name="status" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                            <option value="">الكل</option>
                            @foreach (\App\Models\Ges\EmployeeMovement::STATUSES as $key => $label)
                                <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">الجهة (من أو إلى)</label>
                        <select name="facility_id" class="mt-1 block w-full select2-facilities">
                            <option value=""></option>
                            @foreach ($facilities as $f)
                                <option value="{{ $f->id }}" @selected(request('facility_id') == $f->id)>{{ $f->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-end gap-2">
                        <button class="flex-1 px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">بحث</button>
                        <a href="{{ route('ges.movements.index') }}" class="px-4 py-2 bg-gray-200 rounded-md">مسح</a>
                    </div>
                </form>
                @if (request()->boolean('overdue'))
                    <p class="mt-3 text-sm text-red-600">معروض: تكليف/تنسيب تجاوز تاريخ انتهائه المتوقع ولم يُنهَ.</p>
                @endif
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                @can('ges-movements-create')
                    <div class="mb-4 flex gap-2">
                        @foreach (\App\Models\Ges\EmployeeMovement::TYPES as $key => $label)
                            <a href="{{ route('ges.movements.create', ['type' => $key]) }}"
                                class="px-4 py-2 bg-blue-600 text-white rounded-md text-sm hover:bg-blue-700">+ أمر {{ $label }}</a>
                        @endforeach
                    </div>
                @endcan
                @include('ges.movements._table')
                <div class="mt-4">{{ $movements->links() }}</div>
            </div>
        </div>
    </div>

    @include('ges._select2')
</x-app-layout>
